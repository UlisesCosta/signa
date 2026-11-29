<?php

namespace Tests\Feature;

use App\Firma\FirmaElectronicaUser;
use App\Firma\TextoCanonico;
use App\Models\Certificado;
use App\Models\SolicitudEmpleo;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\SolicitudRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CertificadoAdminService;
use App\Services\CertificadoUsuarioService;
use App\Services\SolicitudCertificadoService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SolicitudesIndexTest extends TestCase
{
    use LazilyRefreshDatabase;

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
     * @return array{datos: array{puesto: string, experiencia: string}, archivos: array{llave_privada: string, llave_publica: string}, usuario: Usuario, certificado: Certificado}
     */
    private function emitirUsuario(array $admin): array
    {
        $datos = [
            'nombre' => 'Juan Pérez',
            'organizacion' => 'Ing. Industrial',
            'correo' => 'juan@tuxtla.tecnm.mx',
        ];

        $solicitud = app(CertificadoUsuarioService::class)->solicitar($datos);
        $registro = app(SolicitudCertificadoRepository::class)->buscarPorFolio($solicitud['folio']);
        $this->assertNotNull($registro);

        app(SolicitudCertificadoService::class)->firmar($registro->id, $admin['llave_privada']);

        $descarga = app(CertificadoUsuarioService::class)->descargar(
            $solicitud['folio'],
            $datos['nombre'],
            $datos['correo'],
        );

        $usuario = app(UsuarioRepository::class)->buscarPorCorreo($datos['correo']);
        $this->assertNotNull($usuario);
        $certificado = app(UsuarioRepository::class)->obtenerCertificadoUsuarioVigente($usuario->id);
        $this->assertNotNull($certificado);
        $this->assertSame(
            $certificado->certificado_pem,
            base64_decode($descarga['certificado'], true),
        );

        return [
            'datos' => [
                'puesto' => 'Desarrollador backend',
                'experiencia' => '3 años',
            ],
            'archivos' => $solicitud['archivos'],
            'usuario' => $usuario,
            'certificado' => $certificado,
        ];
    }

    /**
     * @param  array{archivos: array{llave_privada: string}, usuario: Usuario, certificado: Certificado}  $usuario
     * @param  array<string, mixed>  $datos
     */
    private function guardarSolicitud(array $usuario, array $datos): SolicitudEmpleo
    {
        $firmante = new FirmaElectronicaUser;
        $firmante->setLlavePrivada(base64_decode($usuario['archivos']['llave_privada'], true));
        $firma = $firmante->firmar(TextoCanonico::serializar($datos));

        return app(SolicitudRepository::class)->guardarSolicitud([
            'usuario_id' => $usuario['usuario']->id,
            'datos' => $datos,
            'firma' => $firma,
            'certificado_id' => $usuario['certificado']->id,
        ]);
    }

    public function test_returns_empty_list_when_no_solicitudes_exist(): void
    {
        $response = $this->getJson('/api/solicitudes');

        $response->assertOk()->assertExactJson([
            'ok' => true,
            'solicitudes' => [],
        ]);
    }

    public function test_returns_both_checks_true_for_valid_signature_and_chain(): void
    {
        $admin = $this->generarAdmin();
        $usuario = $this->emitirUsuario($admin);
        $solicitud = $this->guardarSolicitud($usuario, $usuario['datos']);

        $response = $this->getJson('/api/solicitudes');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'solicitudes')
            ->assertJsonPath('solicitudes.0.id', $solicitud->id)
            ->assertJsonPath('solicitudes.0.usuario', 'Juan Pérez')
            ->assertJsonPath('solicitudes.0.datos', $usuario['datos'])
            ->assertJsonPath('solicitudes.0.fecha', fn (string $fecha): bool => str_contains($fecha, 'T'))
            ->assertJsonPath('solicitudes.0.firma_valida', true)
            ->assertJsonPath('solicitudes.0.cadena_valida', true);
    }

    public function test_returns_firma_valida_false_when_signed_data_are_modified(): void
    {
        $admin = $this->generarAdmin();
        $usuario = $this->emitirUsuario($admin);
        $solicitud = $this->guardarSolicitud($usuario, $usuario['datos']);
        $solicitud->datos = [...$usuario['datos'], 'experiencia' => '5 años'];
        $solicitud->save();

        $response = $this->getJson('/api/solicitudes');

        $response->assertOk()
            ->assertJsonPath('solicitudes.0.firma_valida', false)
            ->assertJsonPath('solicitudes.0.cadena_valida', true);
    }

    public function test_returns_cadena_valida_false_after_admin_rotation_without_invalidating_signature(): void
    {
        $admin = $this->generarAdmin();
        $usuario = $this->emitirUsuario($admin);
        $this->guardarSolicitud($usuario, $usuario['datos']);
        $this->generarAdmin('Admin Nuevo');

        $response = $this->getJson('/api/solicitudes');

        $response->assertOk()
            ->assertJsonPath('solicitudes.0.firma_valida', true)
            ->assertJsonPath('solicitudes.0.cadena_valida', false);
    }
}
