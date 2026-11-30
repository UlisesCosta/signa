<?php

namespace Tests\Feature;

use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Firma\TextoCanonico;
use App\Models\Certificado;
use App\Models\SolicitudEmpleo;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CertificadoAdminService;
use App\Services\CertificadoUsuarioService;
use App\Services\SolicitudCertificadoService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SolicitudEmpleoEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array{llave_privada: string, certificado: Certificado}
     */
    private function generarAdmin(): array
    {
        $archivos = app(CertificadoAdminService::class)->generar([
            'nombre' => 'María Gómez',
            'organizacion' => 'Ing. en Sistemas Computacionales',
            'correo' => 'admin@tuxtla.tecnm.mx',
        ]);
        $certificado = app(AdminRepository::class)->obtenerCertificadoAdminVigente();
        $this->assertNotNull($certificado);

        return [
            'llave_privada' => base64_decode($archivos['llave_privada'], true),
            'certificado' => $certificado,
        ];
    }

    /**
     * @param  array{llave_privada: string, certificado: Certificado}  $admin
     * @param  array{nombre: string, organizacion: string, correo: string}  $datos
     * @return array{llave_privada: string, certificado: Certificado, usuario: Usuario}
     */
    private function emitirUsuario(array $admin, array $datos): array
    {
        $solicitud = app(CertificadoUsuarioService::class)->solicitar($datos);
        $registro = app(SolicitudCertificadoRepository::class)->buscarPorFolio($solicitud['folio']);
        $this->assertNotNull($registro);

        app(SolicitudCertificadoService::class)->firmar($registro->id, $admin['llave_privada']);

        $usuario = app(UsuarioRepository::class)->buscarPorCorreo($datos['correo']);
        $this->assertNotNull($usuario);
        $certificado = app(UsuarioRepository::class)->obtenerCertificadoUsuarioVigente($usuario->id);
        $this->assertNotNull($certificado);

        return [
            'llave_privada' => base64_decode($solicitud['archivos']['llave_privada'], true),
            'certificado' => $certificado,
            'usuario' => $usuario,
        ];
    }

    /**
     * Emite un certificado de usuario firmado por el admin pero NO lo guarda en BD.
     *
     * @param  array{llave_privada: string, certificado: Certificado}  $admin
     * @param  array{nombre: string, organizacion: string, correo: string}  $datos
     * @return array{llave_privada: string, certificado_pem: string}
     */
    private function emitirCertificadoNoGuardado(array $admin, array $datos): array
    {
        $usuario = new FirmaElectronicaUser($datos['nombre'], $datos['organizacion'], $datos['correo']);
        $usuario->generarLlaves();

        $emisor = new FirmaElectronicaAdmin;
        $emisor->setLlavePrivada($admin['llave_privada']);
        $emisor->setCertificado($admin['certificado']->certificado_pem);

        return [
            'llave_privada' => $usuario->getLlavePrivada(),
            'certificado_pem' => $usuario->generarCertificado($emisor),
        ];
    }

    public function test_persiste_y_devuelve_mensaje_neutro_cuando_todo_es_valido(): void
    {
        $admin = $this->generarAdmin();
        $titular = $this->emitirUsuario($admin, [
            'nombre' => 'Juan Pérez',
            'organizacion' => 'Ing. Industrial',
            'correo' => 'juan@tuxtla.tecnm.mx',
        ]);
        $datos = ['puesto' => 'Desarrollador backend', 'experiencia' => '3 años'];

        $response = $this->post('/api/solicitudes', [
            'datos' => json_encode($datos),
            'llave_privada' => UploadedFile::fake()->createWithContent('llave.pem', $titular['llave_privada']),
            'certificado' => UploadedFile::fake()->createWithContent('certificado.pem', $titular['certificado']->certificado_pem),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mensaje', 'Tu solicitud fue enviada correctamente y está pendiente de revisión.');

        $this->assertDatabaseHas('solicitud_empleo', [
            'usuario_id' => $titular['usuario']->id,
            'certificado_id' => $titular['certificado']->id,
        ]);

        $solicitud = SolicitudEmpleo::query()->first();
        $this->assertNotNull($solicitud);

        $verificador = new FirmaElectronicaUser;
        $verificador->setCertificado($titular['certificado']->certificado_pem);
        $this->assertTrue($verificador->verificar(TextoCanonico::serializar($datos), $solicitud->firma));
    }

    public function test_guarda_y_el_admin_ve_firma_invalida_cuando_la_llave_no_coincide(): void
    {
        $admin = $this->generarAdmin();
        $titular = $this->emitirUsuario($admin, [
            'nombre' => 'Juan Pérez',
            'organizacion' => 'Ing. Industrial',
            'correo' => 'juan@tuxtla.tecnm.mx',
        ]);
        $otro = $this->emitirUsuario($admin, [
            'nombre' => 'Ana Torres',
            'organizacion' => 'Ing. de Software',
            'correo' => 'ana@tuxtla.tecnm.mx',
        ]);

        $this->post('/api/solicitudes', [
            'datos' => json_encode(['puesto' => 'Desarrollador backend', 'experiencia' => '3 años']),
            'llave_privada' => UploadedFile::fake()->createWithContent('llave.pem', $otro['llave_privada']),
            'certificado' => UploadedFile::fake()->createWithContent('certificado.pem', $titular['certificado']->certificado_pem),
        ])->assertStatus(201);

        $this->assertDatabaseHas('solicitud_empleo', [
            'usuario_id' => $titular['usuario']->id,
            'certificado_id' => $titular['certificado']->id,
        ]);

        $this->getJson('/api/solicitudes')
            ->assertOk()
            ->assertJsonPath('solicitudes.0.firma_valida', false)
            ->assertJsonPath('solicitudes.0.cadena_valida', true);
    }

    public function test_devuelve_error_neutro_cuando_el_certificado_es_desconocido(): void
    {
        $admin = $this->generarAdmin();
        $noGuardado = $this->emitirCertificadoNoGuardado($admin, [
            'nombre' => 'Luis Rojas',
            'organizacion' => 'Ing. Mecatrónica',
            'correo' => 'luis@tuxtla.tecnm.mx',
        ]);

        $response = $this->post('/api/solicitudes', [
            'datos' => json_encode(['puesto' => 'Desarrollador backend', 'experiencia' => '3 años']),
            'llave_privada' => UploadedFile::fake()->createWithContent('llave.pem', $noGuardado['llave_privada']),
            'certificado' => UploadedFile::fake()->createWithContent('certificado.pem', $noGuardado['certificado_pem']),
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'ERROR_SOLICITUD');
    }

    public function test_la_firma_guardada_no_verifica_si_los_datos_se_alteran(): void
    {
        $admin = $this->generarAdmin();
        $titular = $this->emitirUsuario($admin, [
            'nombre' => 'Juan Pérez',
            'organizacion' => 'Ing. Industrial',
            'correo' => 'juan@tuxtla.tecnm.mx',
        ]);
        $datos = ['puesto' => 'Desarrollador backend', 'experiencia' => '3 años'];

        $this->post('/api/solicitudes', [
            'datos' => json_encode($datos),
            'llave_privada' => UploadedFile::fake()->createWithContent('llave.pem', $titular['llave_privada']),
            'certificado' => UploadedFile::fake()->createWithContent('certificado.pem', $titular['certificado']->certificado_pem),
        ])->assertStatus(201);

        $solicitud = SolicitudEmpleo::query()->first();
        $this->assertNotNull($solicitud);

        $verificador = new FirmaElectronicaUser;
        $verificador->setCertificado($titular['certificado']->certificado_pem);
        $alterados = [...$datos, 'experiencia' => '5 años'];

        $this->assertFalse($verificador->verificar(TextoCanonico::serializar($alterados), $solicitud->firma));
    }
}
