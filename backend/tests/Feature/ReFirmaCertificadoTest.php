<?php

namespace Tests\Feature;

use App\Models\SolicitudEmpleo;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Support\FlujoDeCertificados;
use Tests\TestCase;

/**
 * Re-firma de un folio (T9.6b).
 *
 * Si el administrador rota su llave entre firmar un folio y su descarga, el
 * certificado queda no vigente y el folio sigue sin gastarse. El admin debe poder
 * firmarlo otra vez para que el flujo se cierre sin que el usuario empiece de
 * nuevo, sin abrir la puerta a firmar dos veces un folio que ya sirvió.
 */
class ReFirmaCertificadoTest extends TestCase
{
    use FlujoDeCertificados;
    use LazilyRefreshDatabase;

    private function firmar(int $id, array $admin): TestResponse
    {
        return $this->post("/api/admin/solicitudes-certificado/{$id}/firmar", [
            'llave_privada' => UploadedFile::fake()->createWithContent('admin_llave_privada.key', $admin['llave_privada']),
        ], ['Accept' => 'application/json']);
    }

    private function descargar(array $solicitud): TestResponse
    {
        return $this->getJson('/api/usuarios/certificado/descargar?'.http_build_query([
            'folio' => $solicitud['folio'],
            'nombre' => $solicitud['datos']['nombre'],
            'correo' => $solicitud['datos']['correo'],
        ]));
    }

    private function enviarSolicitudEmpleo(array $solicitud, string $certificadoPem): TestResponse
    {
        return $this->post('/api/solicitudes', [
            'datos' => json_encode(['puesto' => 'Desarrollador', 'empresa' => 'ACME'], JSON_UNESCAPED_UNICODE),
            'llave_privada' => UploadedFile::fake()->createWithContent('usuario_llave_privada.key', $solicitud['llave_privada']),
            'certificado' => UploadedFile::fake()->createWithContent('usuario_certificado.crt', $certificadoPem),
        ], ['Accept' => 'application/json']);
    }

    public function test_a_folio_invalidated_by_rotation_is_listed_for_signing_again(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $solicitud = $this->solicitarYFirmarCertificadoUsuario($admin);

        $this->generarCertificadoAdmin('Admin Nuevo');

        $this->getJson('/api/admin/solicitudes-certificado')
            ->assertOk()
            ->assertJsonCount(1, 'solicitudes')
            ->assertJsonPath('solicitudes.0.id', $solicitud['solicitud']->id)
            ->assertJsonPath('solicitudes.0.refirma', true);
    }

    public function test_the_admin_can_sign_again_and_the_user_completes_the_whole_flow(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $solicitud = $this->solicitarYFirmarCertificadoUsuario($admin);
        $certificadoAnterior = $solicitud['solicitud']->certificado_id;

        $adminNuevo = $this->generarCertificadoAdmin('Admin Nuevo');

        $this->firmar($solicitud['solicitud']->id, $adminNuevo)
            ->assertOk()
            ->assertJsonPath('ok', true);

        // El certificado entregado es el nuevo, firmado por la llave vigente.
        $descarga = $this->descargar($solicitud);
        $descarga->assertOk()->assertJsonPath('ok', true);

        $registro = \App\Models\SolicitudCertificado::query()->find($solicitud['solicitud']->id);
        $this->assertNotNull($registro);
        $this->assertNotSame($certificadoAnterior, $registro->certificado_id);
        $this->assertTrue((bool) $registro->certificado->vigente);

        // Y con ese certificado la solicitud de empleo se firma y se guarda.
        $this->enviarSolicitudEmpleo($solicitud, (string) base64_decode($descarga->json('archivos.certificado'), true))
            ->assertCreated();

        $this->assertSame(1, SolicitudEmpleo::query()->count());
        $this->getJson('/api/solicitudes')
            ->assertOk()
            ->assertJsonPath('solicitudes.0.firma_valida', true)
            ->assertJsonPath('solicitudes.0.cadena_valida', true);
    }

    public function test_a_folio_whose_certificate_is_still_vigente_cannot_be_signed_again(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $solicitud = $this->solicitarYFirmarCertificadoUsuario($admin);

        $this->firmar($solicitud['solicitud']->id, $admin)
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'SOLICITUD_YA_FIRMADA');
    }

    public function test_a_downloaded_folio_cannot_be_signed_again_even_after_a_rotation(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $solicitud = $this->solicitarYFirmarCertificadoUsuario($admin);
        $this->descargar($solicitud)->assertOk();

        $adminNuevo = $this->generarCertificadoAdmin('Admin Nuevo');

        $this->firmar($solicitud['solicitud']->id, $adminNuevo)
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'SOLICITUD_YA_FIRMADA');
    }
}
