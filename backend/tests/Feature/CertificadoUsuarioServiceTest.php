<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronicaAdmin;
use App\Models\Certificado;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CertificadoUsuarioService;
use Closure;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Support\CertificadosDePrueba;
use Tests\TestCase;

class CertificadoUsuarioServiceTest extends TestCase
{
    use CertificadosDePrueba;

    private FirmaElectronicaAdmin $admin;

    private Certificado $certificadoAdmin;

    private Mockery\MockInterface $admins;

    private Mockery\MockInterface $usuarios;

    private CertificadoUsuarioService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->crearAdmin();
        $this->certificadoAdmin = $this->certificadoAdminDe($this->admin);

        $this->admins = Mockery::mock(AdminRepository::class);
        $this->usuarios = Mockery::mock(UsuarioRepository::class);

        $this->app->instance(AdminRepository::class, $this->admins);
        $this->app->instance(UsuarioRepository::class, $this->usuarios);

        // El entorno de pruebas no tiene driver PDO: la transacción se simula.
        // Los repositorios también están simulados, así que no hay consultas reales.
        DB::shouldReceive('transaction')->andReturnUsing(fn (Closure $callback) => $callback());

        $this->servicio = $this->app->make(CertificadoUsuarioService::class);
    }

    /**
     * @return array{nombre: string, organizacion: string, correo: string}
     */
    private function datos(): array
    {
        return [
            'nombre' => 'Ana Torres',
            'organizacion' => 'Recursos Humanos',
            'correo' => 'ana@tuxtla.tecnm.mx',
        ];
    }

    public function test_sin_certificado_de_admin_lanza_sin_cert_admin(): void
    {
        $this->admins->expects('obtenerCertificadoAdminVigente')->once()->andReturnNull();

        try {
            $this->servicio->obtenerCertificadoAdmin();
            $this->fail('Se esperaba ApiException.');
        } catch (ApiException $e) {
            $this->assertSame('SIN_CERT_ADMIN', $e->getCodigo());
            $this->assertSame(400, $e->getEstadoHttp());
            $this->assertStringContainsString('certificado de administrador', $e->getMensaje());
        }
    }

    public function test_una_llave_de_admin_ajena_lanza_llave_admin_invalida_sin_guardar_nada(): void
    {
        $this->usuarios->shouldNotReceive('crearUsuario');
        $this->usuarios->shouldNotReceive('guardarCertificado');

        $otroAdmin = $this->crearAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');

        try {
            $this->servicio->emitir($this->datos(), $otroAdmin->getLlavePrivada(), $this->certificadoAdmin);
            $this->fail('Se esperaba ApiException.');
        } catch (ApiException $e) {
            $this->assertSame('LLAVE_ADMIN_INVALIDA', $e->getCodigo());
            $this->assertSame(422, $e->getEstadoHttp());
        }
    }

    public function test_emite_el_certificado_y_guarda_solo_informacion_publica(): void
    {
        $usuario = new Usuario($this->datos());
        $usuario->id = 7;

        $this->usuarios->expects('buscarPorCorreo')
            ->with('ana@tuxtla.tecnm.mx')
            ->andReturnNull();
        $this->usuarios->expects('crearUsuario')
            ->with($this->datos())
            ->andReturn($usuario);
        $this->usuarios->expects('obtenerCertificadoUsuarioVigente')
            ->with(7)
            ->andReturnNull();
        $this->usuarios->expects('guardarCertificado')
            ->once()
            ->with(Mockery::on(function (array $registro): bool {
                $this->assertSame(Certificado::TIPO_USUARIO, $registro['tipo']);
                $this->assertSame(1, $registro['emisor_id']);
                $this->assertSame(7, $registro['usuario_id']);
                $this->assertSame(128, strlen($registro['huella']));
                $this->assertTrue($registro['vigente']);
                $this->assertStringContainsString('CERTIFICATE', $registro['certificado_pem']);
                $this->assertStringContainsString('PUBLIC KEY', $registro['llave_publica_pem']);
                $this->assertStringNotContainsString(
                    'PRIVATE',
                    $registro['certificado_pem'].$registro['llave_publica_pem'],
                );

                return true;
            }))
            ->andReturn(new Certificado);
        $this->usuarios->shouldNotReceive('marcarCertificadoNoVigente');

        $archivos = $this->servicio->emitir(
            $this->datos(),
            $this->admin->getLlavePrivada(),
            $this->certificadoAdmin,
        );

        $this->assertSame(
            ['llave_privada', 'llave_publica', 'certificado'],
            array_keys($archivos),
        );

        $llavePrivada = base64_decode($archivos['llave_privada'], true);
        $llavePublica = base64_decode($archivos['llave_publica'], true);
        $certificado = base64_decode($archivos['certificado'], true);

        $this->assertStringContainsString('PRIVATE KEY', $llavePrivada);
        $this->assertStringContainsString('PUBLIC KEY', $llavePublica);
        $this->assertStringContainsString('CERTIFICATE', $certificado);
        $this->assertStringNotContainsString('PRIVATE', $llavePublica.$certificado);
        $this->assertSame(1, openssl_x509_verify($certificado, $this->admin->getCertificado()));
    }

    public function test_regenerar_marca_el_certificado_anterior_como_no_vigente(): void
    {
        $usuario = new Usuario($this->datos());
        $usuario->id = 7;

        $anterior = new Certificado(['tipo' => Certificado::TIPO_USUARIO]);
        $anterior->id = 3;

        $this->usuarios->expects('buscarPorCorreo')->andReturn($usuario);
        $this->usuarios->shouldNotReceive('crearUsuario');
        $this->usuarios->expects('obtenerCertificadoUsuarioVigente')->with(7)->andReturn($anterior);
        $this->usuarios->expects('guardarCertificado')->once()->andReturn(new Certificado);
        $this->usuarios->expects('marcarCertificadoNoVigente')->once()->with($anterior);

        $this->servicio->emitir($this->datos(), $this->admin->getLlavePrivada(), $this->certificadoAdmin);
    }
}
