<?php

namespace Tests\Feature;

use App\Models\Certificado;
use App\Models\SolicitudCertificado;
use App\Repositories\SolicitudCertificadoRepository;
use App\Services\CertificadoAdminService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Support\FlujoDeCertificados;
use Tests\TestCase;

/**
 * Rotación del certificado de administrador: toda la cadena de confianza depende
 * de esa llave, así que los certificados de usuario emitidos antes dejan de ser
 * válidos en el sistema.
 */
class RotacionCertificadoAdminTest extends TestCase
{
    use FlujoDeCertificados;
    use LazilyRefreshDatabase;

    private function rotarAdmin(string $nombre = 'Admin Nuevo'): void
    {
        app(CertificadoAdminService::class)->generar([
            'nombre' => $nombre,
            'organizacion' => 'Ing. en Sistemas Computacionales',
            'correo' => 'nuevo@tuxtla.tecnm.mx',
        ]);
    }

    public function test_rotating_the_admin_certificate_marks_issued_user_certificates_as_not_vigente(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);
        $this->assertTrue($usuario['certificado']->vigente);

        $this->rotarAdmin();

        $this->assertFalse(
            $usuario['certificado']->refresh()->vigente,
            'El certificado del usuario debió quedar no vigente tras rotar la llave del administrador.',
        );
    }

    public function test_rotation_keeps_the_administrator_row_and_only_one_vigente_admin_certificate(): void
    {
        $this->generarCertificadoAdmin();
        $this->rotarAdmin('Admin Nuevo');

        $this->assertSame(1, \App\Models\Administrador::query()->count());
        $this->assertSame('Admin Nuevo', \App\Models\Administrador::query()->value('nombre'));

        $this->assertSame(1, Certificado::query()
            ->where('tipo', Certificado::TIPO_ADMIN)
            ->where('vigente', true)
            ->count());
    }

    public function test_a_folio_signed_before_a_rotation_cannot_be_downloaded_and_keeps_the_folio_unspent(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $solicitud = $this->solicitarYFirmarCertificadoUsuario($admin);
        $this->assertSame(SolicitudCertificado::ESTADO_FIRMADO, $solicitud['solicitud']->estado);

        // El administrador rota su llave antes de que el usuario descargue.
        $this->rotarAdmin();

        $response = $this->getJson('/api/usuarios/certificado/descargar?'.http_build_query([
            'folio' => $solicitud['folio'],
            'nombre' => $solicitud['datos']['nombre'],
            'correo' => $solicitud['datos']['correo'],
        ]));

        $response->assertStatus(409)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'CERTIFICADO_NO_VIGENTE');

        // No se quemó el folio: el administrador todavía puede volver a firmarlo.
        $registro = app(SolicitudCertificadoRepository::class)->buscarPorFolio($solicitud['folio']);
        $this->assertNotNull($registro);
        $this->assertNull($registro->descargado_en);
    }

    public function test_a_new_user_certificate_issued_after_rotation_stays_vigente(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $this->emitirCertificadoUsuario($admin);

        $adminNuevo = $this->generarCertificadoAdmin('Admin Nuevo');
        $usuarioNuevo = $this->emitirCertificadoUsuario($adminNuevo, [
            'nombre' => 'Ana Torres',
            'correo' => 'ana@tuxtla.tecnm.mx',
        ]);

        $this->assertTrue($usuarioNuevo['certificado']->refresh()->vigente);
    }
}
