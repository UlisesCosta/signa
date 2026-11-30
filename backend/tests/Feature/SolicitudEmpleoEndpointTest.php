<?php

namespace Tests\Feature;

use App\Models\Certificado;
use App\Models\SolicitudEmpleo;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Support\FlujoDeCertificados;
use Tests\TestCase;

/**
 * POST /api/solicitudes: el usuario firma su solicitud con su llave privada y
 * adjunta su certificado; el sistema firma, guarda y verifica la cadena de
 * confianza contra el certificado de administrador vigente.
 */
class SolicitudEmpleoEndpointTest extends TestCase
{
    use FlujoDeCertificados;
    use LazilyRefreshDatabase;

    private const DATOS = [
        'puesto' => 'Desarrollador backend',
        'empresa' => 'ACME',
        'experiencia' => '3 años',
    ];

    private function enviar(string $llavePrivadaPem, string $certificadoPem, array $datos = self::DATOS): TestResponse
    {
        return $this->post('/api/solicitudes', [
            'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            'llave_privada' => UploadedFile::fake()->createWithContent('usuario_llave_privada.key', $llavePrivadaPem),
            'certificado' => UploadedFile::fake()->createWithContent('usuario_certificado.crt', $certificadoPem),
        ], ['Accept' => 'application/json']);
    }

    public function test_signs_and_saves_the_application_with_a_valid_user_certificate(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);

        $response = $this->enviar($usuario['llave_privada'], $usuario['certificado_pem']);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mensaje', 'Solicitud firmada y guardada.')
            ->assertJsonStructure(['ok', 'solicitud' => ['id', 'fecha'], 'mensaje'])
            ->assertJsonPath('solicitud.fecha', fn (string $fecha): bool => str_contains($fecha, 'T'));

        $this->assertSame(1, SolicitudEmpleo::query()->count());

        $solicitud = SolicitudEmpleo::query()->sole();
        $this->assertSame($response->json('solicitud.id'), $solicitud->id);
        $this->assertSame($usuario['usuario']->id, $solicitud->usuario_id);
        $this->assertSame($usuario['certificado']->id, $solicitud->certificado_id);
        $this->assertSame(self::DATOS, $solicitud->datos);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{512}$/', $solicitud->firma);
    }

    public function test_accepts_a_payload_without_the_empresa_field(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);

        // El contrato solo exige `datos` decodificable: los campos concretos del
        // formulario no son una regla del servidor.
        $response = $this->enviar($usuario['llave_privada'], $usuario['certificado_pem'], [
            'puesto' => 'Analista',
            'experiencia' => '2 años',
        ]);

        $response->assertCreated();
        $this->assertSame(1, SolicitudEmpleo::query()->count());
    }

    public function test_the_saved_signature_verifies_against_the_attached_certificate(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);

        $this->enviar($usuario['llave_privada'], $usuario['certificado_pem'])->assertCreated();

        $this->getJson('/api/solicitudes')
            ->assertOk()
            ->assertJsonCount(1, 'solicitudes')
            ->assertJsonPath('solicitudes.0.firma_valida', true)
            ->assertJsonPath('solicitudes.0.cadena_valida', true)
            ->assertJsonPath('solicitudes.0.datos', self::DATOS);
    }

    public function test_never_stores_the_private_key(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);

        $this->enviar($usuario['llave_privada'], $usuario['certificado_pem'])->assertCreated();

        $solicitud = SolicitudEmpleo::query()->sole();

        $valores = [
            'datos' => (string) json_encode($solicitud->datos),
            'firma' => (string) $solicitud->firma,
        ];

        foreach ($valores as $valor) {
            $this->assertStringNotContainsString('PRIVATE KEY', $valor);
        }

        $this->assertSame(
            0,
            Certificado::query()->where('certificado_pem', 'like', '%PRIVATE KEY%')->count(),
        );
    }

    public function test_rejects_a_certificate_issued_by_a_previous_admin_key(): void
    {
        $adminAnterior = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($adminAnterior);

        // El administrador regenera su llave: la cadena de confianza cambia.
        $this->generarCertificadoAdmin('Admin Nuevo');

        $response = $this->enviar($usuario['llave_privada'], $usuario['certificado_pem']);

        $response->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'CERTIFICADO_NO_VIGENTE')
            ->assertJsonPath('mensaje', 'Tu certificado ya no es válido: el administrador regeneró su llave y la cadena de confianza cambió. Solicita un certificado nuevo para firmar tu solicitud.');

        $this->assertSame(0, SolicitudEmpleo::query()->count());
    }

    public function test_rejects_a_certificate_that_the_admin_never_issued(): void
    {
        $this->generarCertificadoAdmin();

        $adminFalso = $this->crearAdminAjeno();
        $usuario = $this->crearUsuarioAjeno($adminFalso);

        $response = $this->enviar($usuario->getLlavePrivada(), $usuario->getCertificado());

        $response->assertStatus(422)
            ->assertJsonPath('codigo', 'CERTIFICADO_NO_EMITIDO_POR_ADMIN');

        $this->assertSame(0, SolicitudEmpleo::query()->count());
    }

    public function test_rejects_a_private_key_that_does_not_belong_to_the_certificate(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);
        $otro = $this->emitirCertificadoUsuario($admin, [
            'nombre' => 'Ana Torres',
            'correo' => 'ana@tuxtla.tecnm.mx',
        ]);

        $response = $this->enviar($otro['llave_privada'], $usuario['certificado_pem']);

        $response->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'LLAVE_INVALIDA');

        $this->assertSame(0, SolicitudEmpleo::query()->count());
    }

    public function test_rejects_an_unreadable_certificate(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);

        $response = $this->enviar($usuario['llave_privada'], 'esto no es un certificado');

        $response->assertStatus(400)
            ->assertJsonPath('codigo', 'CERTIFICADO_INVALIDO');

        $this->assertSame(0, SolicitudEmpleo::query()->count());
    }

    public function test_rejects_the_submission_when_no_admin_certificate_exists(): void
    {
        $response = $this->enviar('llave', 'certificado');

        $response->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SIN_CERT_ADMIN');

        $this->assertSame(0, SolicitudEmpleo::query()->count());
    }

    public function test_rejects_malformed_form_data(): void
    {
        $admin = $this->generarCertificadoAdmin();
        $usuario = $this->emitirCertificadoUsuario($admin);

        $response = $this->post('/api/solicitudes', [
            'datos' => 'no soy json',
            'llave_privada' => UploadedFile::fake()->createWithContent('k', $usuario['llave_privada']),
            'certificado' => UploadedFile::fake()->createWithContent('c', $usuario['certificado_pem']),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(400)->assertJsonPath('codigo', 'VALIDACION');
        $this->assertSame(0, SolicitudEmpleo::query()->count());
    }

    private function crearAdminAjeno(): \App\Firma\FirmaElectronicaAdmin
    {
        $admin = new \App\Firma\FirmaElectronicaAdmin('Otro Admin', 'Área', 'otro@example.com');
        $admin->generarLlaves();
        $admin->generarCertificado();

        return $admin;
    }

    private function crearUsuarioAjeno(\App\Firma\FirmaElectronicaAdmin $admin): \App\Firma\FirmaElectronicaUser
    {
        $usuario = new \App\Firma\FirmaElectronicaUser('Intruso', 'Área', 'intruso@example.com');
        $usuario->generarLlaves();
        $usuario->generarCertificado($admin);

        return $usuario;
    }
}
