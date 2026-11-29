<?php

namespace Tests\Feature;

use App\Firma\FirmaElectronicaAdmin;
use App\Models\Certificado;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\UsuarioRepository;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Support\CertificadosDePrueba;
use Tests\TestCase;

class UsuarioCertificadoEndpointTest extends TestCase
{
    use CertificadosDePrueba;

    private FirmaElectronicaAdmin $admin;

    private Certificado $certificadoAdmin;

    private Mockery\MockInterface $admins;

    private Mockery\MockInterface $usuarios;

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
        DB::shouldReceive('transaction')->andReturnUsing(fn (Closure $callback) => $callback());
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

    public function test_sin_certificado_de_admin_devuelve_400_con_el_formato_unificado(): void
    {
        $this->admins->expects('obtenerCertificadoAdminVigente')->andReturnNull();

        $response = $this->postJson('/api/usuarios/certificado', []);

        $response->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SIN_CERT_ADMIN')
            ->assertJsonPath('mensaje', fn (string $mensaje): bool => str_contains($mensaje, 'certificado de administrador'));
    }

    public function test_los_datos_invalidos_devuelven_422_con_codigo_validacion(): void
    {
        $this->admins->expects('obtenerCertificadoAdminVigente')->andReturn($this->certificadoAdmin);

        $response = $this->postJson('/api/usuarios/certificado', []);

        $response->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'Escribe tu nombre.');
    }

    public function test_la_llave_de_admin_ajena_devuelve_422_sin_guardar(): void
    {
        $this->admins->expects('obtenerCertificadoAdminVigente')->andReturn($this->certificadoAdmin);
        $this->usuarios->shouldNotReceive('crearUsuario');
        $this->usuarios->shouldNotReceive('guardarCertificado');

        $otroAdmin = $this->crearAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');

        $response = $this->post('/api/usuarios/certificado', $this->datos() + [
            'llave_admin' => UploadedFile::fake()->createWithContent(
                'admin.key',
                $otroAdmin->getLlavePrivada(),
            ),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'LLAVE_ADMIN_INVALIDA');
    }

    public function test_emite_el_certificado_y_devuelve_los_tres_archivos_en_base64(): void
    {
        $this->admins->expects('obtenerCertificadoAdminVigente')->andReturn($this->certificadoAdmin);

        $usuario = new Usuario($this->datos());
        $usuario->id = 7;

        $this->usuarios->expects('buscarPorCorreo')->with('ana@tuxtla.tecnm.mx')->andReturnNull();
        $this->usuarios->expects('crearUsuario')->with($this->datos())->andReturn($usuario);
        $this->usuarios->expects('obtenerCertificadoUsuarioVigente')->with(7)->andReturnNull();
        $this->usuarios->expects('guardarCertificado')->once()->andReturn(new Certificado);

        $response = $this->post('/api/usuarios/certificado', $this->datos() + [
            'llave_admin' => UploadedFile::fake()->createWithContent(
                'admin.key',
                $this->admin->getLlavePrivada(),
            ),
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mensaje', 'Certificado de usuario generado.')
            ->assertJsonStructure([
                'archivos' => ['llave_privada', 'llave_publica', 'certificado'],
            ]);

        $archivos = $response->json('archivos');
        $certificado = base64_decode($archivos['certificado'], true);

        $this->assertStringContainsString('PRIVATE KEY', base64_decode($archivos['llave_privada'], true));
        $this->assertStringContainsString('PUBLIC KEY', base64_decode($archivos['llave_publica'], true));
        $this->assertSame(1, openssl_x509_verify($certificado, $this->admin->getCertificado()));
    }
}
