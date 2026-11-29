<?php

namespace Tests\Feature;

use App\Firma\FirmaElectronicaAdmin;
use App\Models\Certificado;
use App\Models\SolicitudCertificado;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\UsuarioRepository;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ParseoCertificados;
use Tests\TestCase;

/**
 * Flujo por folio del certificado de usuario (T2.1, T2.2 y T2.3).
 *
 * La firma del admin se hace directamente con FirmaElectronicaAdmin y los
 * repositorios, igual que lo hace T3.8, para que estas pruebas no dependan del
 * contrato HTTP de ese endpoint.
 */
class UsuarioCertificadoEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;
    use ParseoCertificados;

    private const URL_SOLICITUD = '/api/usuarios/certificado/solicitud';

    private const URL_DESCARGA = '/api/usuarios/certificado/descargar';

    /**
     * @return array{nombre: string, organizacion: string, correo: string}
     */
    private function datosUsuario(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Juan Pérez',
            'organizacion' => 'Ing. Industrial',
            'correo' => 'juan@tuxtla.tecnm.mx',
        ];
    }

    private function descargar(string $folio, array $datos): TestResponse
    {
        return $this->getJson(self::URL_DESCARGA.'?'.http_build_query(['folio' => $folio] + $datos));
    }

    /**
     * Genera el certificado del admin (por la API) y devuelve su llave y certificado.
     *
     * @return array{llave_privada: string, certificado: string}
     */
    private function crearAdmin(): array
    {
        $archivos = $this->postJson('/api/admin/certificado', [
            'nombre' => 'María Gómez',
            'organizacion' => 'Ing. en Sistemas Computacionales',
            'correo' => 'admin@tuxtla.tecnm.mx',
        ])->assertOk()->json('archivos');

        return [
            'llave_privada' => base64_decode($archivos['llave_privada'], true),
            'certificado' => base64_decode($archivos['certificado'], true),
        ];
    }

    /**
     * Firma la solicitud como lo hace T3.8: firma el CSR y guarda el certificado.
     */
    private function firmarComoAdmin(string $folio, array $admin): Certificado
    {
        $solicitudes = app(SolicitudCertificadoRepository::class);
        $usuarios = app(UsuarioRepository::class);

        $solicitud = $solicitudes->buscarPorFolio($folio);
        $this->assertNotNull($solicitud);

        $firmante = new FirmaElectronicaAdmin;
        $firmante->setLlavePrivada($admin['llave_privada']);
        $firmante->setCertificado($admin['certificado']);
        $pem = $firmante->firmarCsrUsuario($solicitud->csr_pem);
        $firmante->setLlavePrivada(null);

        $certAdmin = Certificado::query()->where('tipo', Certificado::TIPO_ADMIN)->where('vigente', true)->sole();
        $usuario = $usuarios->buscarPorCorreo($solicitud->correo) ?? $usuarios->crearUsuario([
            'nombre' => $solicitud->nombre,
            'organizacion' => $solicitud->organizacion,
            'correo' => $solicitud->correo,
        ]);

        $certificado = $usuarios->guardarCertificado([
            'tipo' => Certificado::TIPO_USUARIO,
            'emisor_id' => $certAdmin->emisor_id,
            'usuario_id' => $usuario->id,
            'certificado_pem' => $pem,
            'llave_publica_pem' => FirmaElectronicaAdmin::extraerLlavePublicaDeCsr($solicitud->csr_pem),
            'huella' => FirmaElectronicaAdmin::huellaDe($pem),
            'vigente' => true,
        ]);

        $solicitudes->marcarFirmado($solicitud, $certificado->id);

        return $certificado;
    }

    // ---- T2.1: solicitud -------------------------------------------------

    public function test_solicitar_sin_certificado_admin_devuelve_400_y_no_guarda_nada(): void
    {
        $response = $this->postJson(self::URL_SOLICITUD, $this->datosUsuario());

        $response->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SIN_CERT_ADMIN')
            ->assertJsonPath('mensaje', fn (string $mensaje): bool => str_contains($mensaje, 'certificado de administrador'));
        $response->assertJsonMissingPath('archivos');

        $this->assertDatabaseCount('solicitud_certificado', 0);
        $this->assertDatabaseCount('usuario', 0);
        $this->assertDatabaseCount('certificado', 0);
    }

    public function test_solicitar_devuelve_folio_y_las_dos_llaves_y_guarda_solo_el_csr(): void
    {
        $this->crearAdmin();
        $datos = $this->datosUsuario();

        $response = $this->postJson(self::URL_SOLICITUD, $datos);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['folio', 'archivos' => ['llave_privada', 'llave_publica'], 'mensaje'])
            ->assertJsonMissingPath('archivos.certificado');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $folio = $response->json('folio');
        $this->assertSame(32, strlen($folio));

        $privada = base64_decode($response->json('archivos.llave_privada'), true);
        $publica = base64_decode($response->json('archivos.llave_publica'), true);
        $this->assertStringContainsString('PRIVATE KEY', $privada);
        $this->assertStringContainsString('PUBLIC KEY', $publica);

        $solicitud = SolicitudCertificado::query()->sole();
        $this->assertSame($folio, $solicitud->folio);
        $this->assertSame(SolicitudCertificado::ESTADO_PENDIENTE, $solicitud->estado);
        $this->assertNull($solicitud->certificado_id);
        $this->assertNull($solicitud->descargado_en);
        $this->assertDatabaseHas('solicitud_certificado', $datos);

        // El CSR lleva los datos del titular y la llave pública que se entregó.
        $subject = $this->subjectDeCsr($solicitud->csr_pem);
        $this->assertSame($datos['nombre'], $subject['CN']);
        $this->assertSame($datos['organizacion'], $subject['OU']);
        $this->assertSame($datos['correo'], $subject['emailAddress']);
        $this->assertSame(
            openssl_pkey_get_details(openssl_pkey_get_private($privada))['key'],
            FirmaElectronicaAdmin::extraerLlavePublicaDeCsr($solicitud->csr_pem),
        );
        $this->assertSame($publica, FirmaElectronicaAdmin::extraerLlavePublicaDeCsr($solicitud->csr_pem));

        // Ninguna llave privada queda en la base de datos.
        $this->assertStringNotContainsString('PRIVATE', json_encode(DB::table('solicitud_certificado')->get()));
    }

    public function test_solicitar_con_datos_invalidos_devuelve_422_y_no_guarda_nada(): void
    {
        $this->postJson(self::URL_SOLICITUD, [])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'Escribe tu nombre.');

        $this->postJson(self::URL_SOLICITUD, $this->datosUsuario(['correo' => 'no-es-correo']))
            ->assertUnprocessable()
            ->assertJsonPath('mensaje', 'El correo no tiene un formato válido.');

        $this->assertDatabaseCount('solicitud_certificado', 0);
    }

    public function test_solicitar_rechaza_nombre_y_organizacion_de_mas_de_64_caracteres(): void
    {
        $this->crearAdmin();

        $this->postJson(self::URL_SOLICITUD, $this->datosUsuario(['nombre' => str_repeat('a', 65)]))
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VALIDACION');

        $this->postJson(self::URL_SOLICITUD, $this->datosUsuario(['organizacion' => str_repeat('a', 65)]))
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VALIDACION');

        $this->postJson(self::URL_SOLICITUD, $this->datosUsuario(['nombre' => str_repeat('a', 64)]))->assertOk();
    }

    public function test_cada_solicitud_recibe_un_folio_distinto(): void
    {
        $this->crearAdmin();

        $uno = $this->postJson(self::URL_SOLICITUD, $this->datosUsuario())->json('folio');
        $dos = $this->postJson(self::URL_SOLICITUD, $this->datosUsuario())->json('folio');

        $this->assertNotSame($uno, $dos);
        $this->assertDatabaseCount('solicitud_certificado', 2);
    }

    // ---- T2.2: descarga --------------------------------------------------

    public function test_descargar_con_solicitud_pendiente_devuelve_409_y_no_caduca_el_folio(): void
    {
        $this->crearAdmin();
        $datos = $this->datosUsuario();
        $folio = $this->postJson(self::URL_SOLICITUD, $datos)->json('folio');

        $this->descargar($folio, $datos)
            ->assertStatus(409)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'SOLICITUD_PENDIENTE');

        $this->assertNull(SolicitudCertificado::query()->sole()->descargado_en);
    }

    public function test_folio_inexistente_o_datos_que_no_coinciden_dan_el_mismo_error(): void
    {
        $this->crearAdmin();
        $datos = $this->datosUsuario();
        $folio = $this->postJson(self::URL_SOLICITUD, $datos)->json('folio');

        $inexistente = $this->descargar(str_repeat('0', 32), $datos);
        $otroNombre = $this->descargar($folio, $this->datosUsuario(['nombre' => 'Otra Persona']));
        $otroCorreo = $this->descargar($folio, $this->datosUsuario(['correo' => 'otro@tuxtla.tecnm.mx']));

        foreach ([$inexistente, $otroNombre, $otroCorreo] as $respuesta) {
            $respuesta->assertNotFound()
                ->assertJsonPath('ok', false)
                ->assertJsonPath('codigo', 'FOLIO_INVALIDO');
        }
        // No se distingue "no existe" de "no coincide": no se puede sondear qué folios existen.
        $this->assertSame($inexistente->json('mensaje'), $otroNombre->json('mensaje'));
    }

    public function test_descargar_sin_parametros_devuelve_422(): void
    {
        $this->getJson(self::URL_DESCARGA)
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'Escribe tu folio.');
    }

    public function test_flujo_completo_solicitar_firmar_descargar_y_folio_caducado(): void
    {
        $datos = $this->datosUsuario();
        $admin = $this->crearAdmin();

        $solicitud = $this->postJson(self::URL_SOLICITUD, $datos);
        $folio = $solicitud->json('folio');
        $llaveUsuario = base64_decode($solicitud->json('archivos.llave_privada'), true);

        $this->firmarComoAdmin($folio, $admin);

        $descarga = $this->descargar($folio, $datos);
        $descarga->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['archivos' => ['certificado'], 'mensaje']);
        $this->assertStringContainsString('no-store', $descarga->headers->get('Cache-Control'));

        $certificado = base64_decode($descarga->json('archivos.certificado'), true);
        $parse = $this->parsearCertificado($certificado);

        // Firmado por el admin, a nombre del usuario, y corresponde a la llave que se le entregó.
        $this->assertSame(1, openssl_x509_verify($certificado, $admin['certificado']));
        $this->assertSame($datos['nombre'], $parse['subject']['CN']);
        $this->assertStringContainsString('CA:FALSE', $parse['info']['extensions']['basicConstraints']);
        $this->assertTrue(openssl_x509_check_private_key($certificado, openssl_pkey_get_private($llaveUsuario)));

        // El folio ya no sirve (T7.8), ni siquiera con los datos correctos.
        $this->descargar($folio, $datos)
            ->assertStatus(410)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'FOLIO_CADUCADO');
        $this->assertNotNull(SolicitudCertificado::query()->sole()->descargado_en);

        // Ninguna llave privada en ninguna tabla.
        foreach (['administrador', 'usuario', 'certificado', 'solicitud_certificado'] as $tabla) {
            $this->assertStringNotContainsString('PRIVATE', json_encode(DB::table($tabla)->get()), $tabla);
        }
    }

    public function test_un_intento_con_datos_incorrectos_no_consume_el_folio(): void
    {
        $datos = $this->datosUsuario();
        $admin = $this->crearAdmin();
        $folio = $this->postJson(self::URL_SOLICITUD, $datos)->json('folio');
        $this->firmarComoAdmin($folio, $admin);

        $this->descargar($folio, $this->datosUsuario(['nombre' => 'Intruso']))->assertNotFound();
        $this->assertNull(SolicitudCertificado::query()->sole()->descargado_en);

        $this->descargar($folio, $datos)->assertOk();
    }

    public function test_nombre_y_correo_se_comparan_sin_distinguir_mayusculas_ni_espacios_de_mas(): void
    {
        $admin = $this->crearAdmin();
        $folio = $this->postJson(self::URL_SOLICITUD, $this->datosUsuario())->json('folio');
        $this->firmarComoAdmin($folio, $admin);

        $this->descargar($folio, [
            'nombre' => '  JUAN   pérez ',
            'correo' => 'Juan@Tuxtla.TecNM.mx',
        ])->assertOk();
    }

    public function test_el_endpoint_viejo_de_un_solo_paso_ya_no_existe(): void
    {
        $this->postJson('/api/usuarios/certificado', $this->datosUsuario())->assertNotFound();
    }
}
