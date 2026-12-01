<?php

namespace Tests\Feature;

use App\Firma\FirmaElectronica;
use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Firma\TextoCanonico;
use App\Models\Certificado;
use App\Models\SolicitudCertificado;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CertificadoAdminService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\ParseoCertificados;
use Tests\TestCase;

class SolicitudCertificadoEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;
    use ParseoCertificados;

    /**
     * @return array{archivos: array{llave_privada: string, llave_publica: string, certificado: string}, llave_privada: string, certificado: Certificado}
     */
    private function generarAdmin(string $nombre = 'María Gómez'): array
    {
        $archivos = app(CertificadoAdminService::class)->generar([
            'nombre' => $nombre,
            'organizacion' => 'Ing. en Sistemas Computacionales',
            'correo' => 'admin@tuxtla.tecnm.mx',
        ]);
        $certificado = app(AdminRepository::class)->obtenerCertificadoAdminVigente();
        $this->assertNotNull($certificado);

        return [
            'archivos' => $archivos,
            'llave_privada' => base64_decode($archivos['llave_privada'], true),
            'certificado' => $certificado,
        ];
    }

    /**
     * @param  array{nombre?: string, organizacion?: string, correo?: string}  $datos
     * @return array{solicitud: SolicitudCertificado, firmante: FirmaElectronicaUser, datos: array}
     */
    private function crearSolicitudPendiente(array $datos = []): array
    {
        $datos += [
            'nombre' => 'Ana Torres',
            'organizacion' => 'Recursos Humanos',
            'correo' => 'ana@tuxtla.tecnm.mx',
        ];

        $firmante = new FirmaElectronicaUser($datos['nombre'], $datos['organizacion'], $datos['correo']);
        $firmante->generarLlaves();

        $solicitud = app(SolicitudCertificadoRepository::class)->crearSolicitud(
            $datos + ['csr_pem' => $firmante->crearCsr()],
        );

        return [
            'solicitud' => $solicitud,
            'firmante' => $firmante,
            'datos' => $datos,
        ];
    }

    private function firmar(int $id, string $llavePrivada)
    {
        return $this->post("/api/admin/solicitudes-certificado/{$id}/firmar", [
            'llave_privada' => UploadedFile::fake()->createWithContent('admin.key', $llavePrivada),
        ]);
    }

    public function test_index_returns_only_pending_requests_without_csr_or_folio(): void
    {
        $primera = $this->crearSolicitudPendiente()['solicitud'];
        $this->crearSolicitudPendiente(['correo' => 'beatriz@tuxtla.tecnm.mx']);

        $response = $this->getJson('/api/admin/solicitudes-certificado');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'solicitudes')
            ->assertJsonPath('solicitudes.0.id', $primera->id)
            ->assertJsonPath('solicitudes.0.nombre', 'Ana Torres')
            ->assertJsonPath('solicitudes.0.organizacion', 'Recursos Humanos')
            ->assertJsonPath('solicitudes.0.correo', 'ana@tuxtla.tecnm.mx')
            ->assertJsonPath('solicitudes.0.estado', SolicitudCertificado::ESTADO_PENDIENTE);

        $this->assertArrayNotHasKey('csr_pem', $response->json('solicitudes.0'));
        $this->assertArrayNotHasKey('folio', $response->json('solicitudes.0'));
    }

    public function test_firmar_creates_the_user_certificate_and_marks_the_request_signed(): void
    {
        $admin = $this->generarAdmin();
        $pendiente = $this->crearSolicitudPendiente();

        $response = $this->firmar($pendiente['solicitud']->id, $admin['llave_privada']);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mensaje', 'Certificado firmado correctamente.')
            ->assertJsonPath('folio', $pendiente['solicitud']->folio)
            ->assertJsonPath('certificado_id', fn ($id): bool => is_int($id) && $id > 0);

        $certificadoId = $response->json('certificado_id');
        $solicitud = $pendiente['solicitud']->refresh();

        $this->assertSame(SolicitudCertificado::ESTADO_FIRMADO, $solicitud->estado);
        $this->assertSame($certificadoId, $solicitud->certificado_id);
        $this->assertDatabaseCount('usuario', 1);
        $this->assertDatabaseCount('certificado', 2);

        $certificado = Certificado::query()->findOrFail($certificadoId);
        $this->assertSame(Certificado::TIPO_USUARIO, $certificado->tipo);
        $this->assertTrue($certificado->vigente);
        $this->assertSame(128, strlen($certificado->huella));
        $this->assertStringContainsString('CERTIFICATE', $certificado->certificado_pem);
        $this->assertStringContainsString('PUBLIC KEY', $certificado->llave_publica_pem);
        $this->assertStringNotContainsString(
            'PRIVATE',
            $certificado->certificado_pem.$certificado->llave_publica_pem,
        );
        $this->assertSame(
            FirmaElectronica::extraerLlavePublicaDeCsr($solicitud->csr_pem),
            $certificado->llave_publica_pem,
        );
        $this->assertSame(
            1,
            openssl_x509_verify($certificado->certificado_pem, $admin['certificado']->certificado_pem),
        );

        $parse = $this->parsearCertificado($certificado->certificado_pem);

        $this->assertSame('Ana Torres', $parse['subject']['CN']);
        $this->assertSame('Recursos Humanos', $parse['subject']['OU']);
        $this->assertSame('ana@tuxtla.tecnm.mx', $parse['subject']['emailAddress']);
        $this->assertStringContainsString('CA:FALSE', $parse['info']['extensions']['basicConstraints']);

        $usuario = Usuario::query()->where('correo', 'ana@tuxtla.tecnm.mx')->sole();
        $this->assertSame('Ana Torres', $usuario->nombre);

        $pendiente['firmante']->setCertificado($certificado->certificado_pem);
        $texto = TextoCanonico::serializar(['puesto' => 'Desarrollador backend']);
        $firma = $pendiente['firmante']->firmar($texto);
        $this->assertTrue($pendiente['firmante']->verificar($texto, $firma));
    }

    public function test_firmar_with_a_foreign_key_returns_422_and_saves_nothing(): void
    {
        $this->generarAdmin();
        $pendiente = $this->crearSolicitudPendiente();

        $otroAdmin = new FirmaElectronicaAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');
        $otroAdmin->generarLlaves();
        $otroAdmin->generarCertificado();

        $response = $this->firmar($pendiente['solicitud']->id, $otroAdmin->getLlavePrivada());

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'LLAVE_ADMIN_INVALIDA');

        $pendiente['solicitud']->refresh();
        $this->assertSame(SolicitudCertificado::ESTADO_PENDIENTE, $pendiente['solicitud']->estado);
        $this->assertDatabaseCount('certificado', 1);
        $this->assertDatabaseCount('usuario', 0);
    }

    public function test_firmar_with_a_file_that_is_not_a_private_key_returns_422_and_saves_nothing(): void
    {
        $this->generarAdmin();
        $pendiente = $this->crearSolicitudPendiente();

        // Un archivo con extension valida pero contenido que no es una llave:
        // el filtro del navegador no alcanza, el servidor tiene que rechazarlo.
        $response = $this->firmar($pendiente['solicitud']->id, "%PDF-1.4
esto no es una llave privada
");

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'LLAVE_ADMIN_INVALIDA');

        $pendiente['solicitud']->refresh();
        $this->assertSame(SolicitudCertificado::ESTADO_PENDIENTE, $pendiente['solicitud']->estado);
        $this->assertDatabaseCount('certificado', 1);
        $this->assertDatabaseCount('usuario', 0);
    }

    public function test_firmar_an_already_signed_request_returns_422(): void
    {
        $admin = $this->generarAdmin();
        $pendiente = $this->crearSolicitudPendiente();

        $this->firmar($pendiente['solicitud']->id, $admin['llave_privada'])->assertOk();

        $response = $this->firmar($pendiente['solicitud']->id, $admin['llave_privada']);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SOLICITUD_YA_FIRMADA');
        $this->assertDatabaseCount('certificado', 2);
    }

    public function test_firmar_a_missing_request_returns_404(): void
    {
        $admin = $this->generarAdmin();

        $response = $this->firmar(999999, $admin['llave_privada']);

        $response->assertNotFound()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SOLICITUD_NO_ENCONTRADA');
    }

    public function test_firmar_without_an_admin_certificate_returns_400(): void
    {
        $pendiente = $this->crearSolicitudPendiente();
        $emisor = new FirmaElectronicaAdmin('Sin Certificado', 'Sistemas', 'sin@tuxtla.tecnm.mx');
        $emisor->generarLlaves();

        $response = $this->firmar($pendiente['solicitud']->id, $emisor->getLlavePrivada());

        $response->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SIN_CERT_ADMIN');

        $pendiente['solicitud']->refresh();
        $this->assertSame(SolicitudCertificado::ESTADO_PENDIENTE, $pendiente['solicitud']->estado);
        $this->assertDatabaseCount('certificado', 0);
        $this->assertDatabaseCount('usuario', 0);
    }

    public function test_firmar_without_the_key_file_returns_422_validation(): void
    {
        $pendiente = $this->crearSolicitudPendiente();

        $response = $this->post("/api/admin/solicitudes-certificado/{$pendiente['solicitud']->id}/firmar", []);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'Adjunta la llave privada del administrador.');
    }

    public function test_firmar_with_a_non_file_key_returns_422_validation(): void
    {
        $pendiente = $this->crearSolicitudPendiente();

        $response = $this->post("/api/admin/solicitudes-certificado/{$pendiente['solicitud']->id}/firmar", [
            'llave_privada' => 'esto-no-es-un-archivo',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'La llave privada del administrador debe subirse como archivo.');
    }

    public function test_regenerar_certificado_marca_el_anterior_no_vigente(): void
    {
        $admin = $this->generarAdmin();
        $primera = $this->crearSolicitudPendiente();
        $respuestaPrimera = $this->firmar($primera['solicitud']->id, $admin['llave_privada'])->assertOk();
        $certificadoAnterior = Certificado::query()->findOrFail($respuestaPrimera->json('certificado_id'));

        $segunda = $this->crearSolicitudPendiente();
        $respuestaSegunda = $this->firmar($segunda['solicitud']->id, $admin['llave_privada'])->assertOk();
        $certificadoNuevo = Certificado::query()->findOrFail($respuestaSegunda->json('certificado_id'));

        $certificadoAnterior->refresh();

        $this->assertFalse($certificadoAnterior->vigente);
        $this->assertTrue($certificadoNuevo->vigente);
        $this->assertDatabaseCount('usuario', 1);
        $this->assertDatabaseCount('certificado', 3);

        $usuario = Usuario::query()->sole();
        $vigente = app(UsuarioRepository::class)->obtenerCertificadoUsuarioVigente($usuario->id);
        $this->assertSame($certificadoNuevo->id, $vigente?->id);
    }

    public function test_firmar_con_un_csr_ilegible_devuelve_500_y_deja_la_solicitud_pendiente(): void
    {
        $admin = $this->generarAdmin();
        $solicitud = app(SolicitudCertificadoRepository::class)->crearSolicitud([
            'nombre' => 'Ana Torres',
            'organizacion' => 'Recursos Humanos',
            'correo' => 'ana@tuxtla.tecnm.mx',
            'csr_pem' => 'basura',
        ]);

        $response = $this->firmar($solicitud->id, $admin['llave_privada']);

        $response->assertStatus(500)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'ERROR_CRIPTO');

        $solicitud->refresh();
        $this->assertSame(SolicitudCertificado::ESTADO_PENDIENTE, $solicitud->estado);
        $this->assertDatabaseCount('certificado', 1);
        $this->assertDatabaseCount('usuario', 0);
    }
}
