<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Models\Certificado;
use App\Models\SolicitudCertificado;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\SolicitudCertificadoService;
use Closure;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Support\CertificadosDePrueba;
use Tests\TestCase;

class SolicitudCertificadoServiceTest extends TestCase
{
    use CertificadosDePrueba;

    private FirmaElectronicaAdmin $admin;

    private Certificado $certificadoAdmin;

    private Mockery\MockInterface $solicitudes;

    private Mockery\MockInterface $admins;

    private Mockery\MockInterface $usuarios;

    private SolicitudCertificadoService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->crearAdmin();
        $this->certificadoAdmin = $this->certificadoAdminDe($this->admin);

        $this->solicitudes = Mockery::mock(SolicitudCertificadoRepository::class);
        $this->admins = Mockery::mock(AdminRepository::class);
        $this->usuarios = Mockery::mock(UsuarioRepository::class);

        $this->app->instance(SolicitudCertificadoRepository::class, $this->solicitudes);
        $this->app->instance(AdminRepository::class, $this->admins);
        $this->app->instance(UsuarioRepository::class, $this->usuarios);

        DB::shouldReceive('transaction')->andReturnUsing(fn (Closure $callback) => $callback());

        $this->servicio = $this->app->make(SolicitudCertificadoService::class);
    }

    /**
     * Solicitud pendiente con un CSR real del usuario.
     */
    private function solicitudPendiente(): SolicitudCertificado
    {
        $usuario = new FirmaElectronicaUser('Ana Torres', 'Recursos Humanos', 'ana@tuxtla.tecnm.mx');
        $usuario->generarLlaves();

        $solicitud = new SolicitudCertificado([
            'folio' => 'abc123',
            'nombre' => 'Ana Torres',
            'organizacion' => 'Recursos Humanos',
            'correo' => 'ana@tuxtla.tecnm.mx',
            'csr_pem' => $usuario->crearCsr(),
            'estado' => SolicitudCertificado::ESTADO_PENDIENTE,
        ]);
        $solicitud->id = 1;

        return $solicitud;
    }

    public function test_firmar_genera_el_certificado_y_guarda_solo_informacion_publica(): void
    {
        $solicitud = $this->solicitudPendiente();
        $usuario = new Usuario($solicitud->only(['nombre', 'organizacion', 'correo']));
        $usuario->id = 7;

        $this->solicitudes->expects('obtener')->with(1)->andReturn($solicitud);
        $this->admins->expects('obtenerCertificadoAdminVigente')->andReturn($this->certificadoAdmin);

        $this->usuarios->expects('buscarPorCorreo')->with('ana@tuxtla.tecnm.mx')->andReturnNull();
        $this->usuarios->expects('crearUsuario')->andReturn($usuario);
        $this->usuarios->expects('obtenerCertificadoUsuarioVigente')->with(7)->andReturnNull();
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
            ->andReturnUsing(function (array $registro): Certificado {
                $certificado = new Certificado($registro);
                $certificado->id = 5;

                return $certificado;
            });

        $this->solicitudes->expects('marcarFirmado')->once()->with($solicitud, 5);

        $resultado = $this->servicio->firmar(1, $this->admin->getLlavePrivada());

        $this->assertSame('abc123', $resultado['folio']);
        $this->assertSame(5, $resultado['certificado_id']);
    }

    public function test_firmar_con_llave_ajena_no_guarda_nada(): void
    {
        $solicitud = $this->solicitudPendiente();
        $otroAdmin = $this->crearAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');

        $this->solicitudes->expects('obtener')->with(1)->andReturn($solicitud);
        $this->admins->expects('obtenerCertificadoAdminVigente')->andReturn($this->certificadoAdmin);

        $this->usuarios->shouldNotReceive('crearUsuario');
        $this->usuarios->shouldNotReceive('guardarCertificado');

        try {
            $this->servicio->firmar(1, $otroAdmin->getLlavePrivada());
            $this->fail('Se esperaba ApiException.');
        } catch (ApiException $e) {
            $this->assertSame('LLAVE_ADMIN_INVALIDA', $e->getCodigo());
            $this->assertSame(422, $e->getEstadoHttp());
        }
    }

    public function test_firmar_una_solicitud_ya_firmada_lanza_error(): void
    {
        $solicitud = $this->solicitudPendiente();
        $solicitud->estado = SolicitudCertificado::ESTADO_FIRMADO;

        $this->solicitudes->expects('obtener')->with(1)->andReturn($solicitud);

        try {
            $this->servicio->firmar(1, $this->admin->getLlavePrivada());
            $this->fail('Se esperaba ApiException.');
        } catch (ApiException $e) {
            $this->assertSame('SOLICITUD_YA_FIRMADA', $e->getCodigo());
            $this->assertSame(422, $e->getEstadoHttp());
        }
    }

    public function test_listar_pendientes_devuelve_el_mapeo_sin_el_csr(): void
    {
        $solicitud = $this->solicitudPendiente();

        $this->solicitudes->expects('listarPendientes')
            ->andReturn(collect([$solicitud]));

        $resultado = $this->servicio->listarPendientes();

        $this->assertCount(1, $resultado['solicitudes']);
        $this->assertSame('Ana Torres', $resultado['solicitudes'][0]['nombre']);
        $this->assertSame('pendiente', $resultado['solicitudes'][0]['estado']);
        $this->assertArrayNotHasKey('csr_pem', $resultado['solicitudes'][0]);
        $this->assertArrayNotHasKey('folio', $resultado['solicitudes'][0]);
    }
}
