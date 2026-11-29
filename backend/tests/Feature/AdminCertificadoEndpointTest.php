<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Certificado;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Support\ParseoCertificados;
use Tests\TestCase;

class AdminCertificadoEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;
    use ParseoCertificados;

    /**
     * @return array{nombre: string, organizacion: string, correo: string}
     */
    private function datosAdmin(string $nombre = 'María Gómez'): array
    {
        return [
            'nombre' => $nombre,
            'organizacion' => 'Ing. en Sistemas Computacionales',
            'correo' => 'admin@tuxtla.tecnm.mx',
        ];
    }

    public function test_estado_returns_false_when_no_certificate_exists(): void
    {
        $response = $this->getJson('/api/admin/estado');

        $response->assertOk()->assertExactJson([
            'ok' => true,
            'existe' => false,
        ]);
    }

    public function test_estado_returns_admin_data_when_certificate_exists(): void
    {
        $datos = $this->datosAdmin();

        $this->postJson('/api/admin/certificado', $datos)->assertOk();

        $response = $this->getJson('/api/admin/estado');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('existe', true)
            ->assertJsonPath('administrador.nombre', $datos['nombre'])
            ->assertJsonPath('administrador.organizacion', $datos['organizacion'])
            ->assertJsonPath('administrador.correo', $datos['correo'])
            ->assertJsonPath('huella', fn (string $huella): bool => strlen($huella) === 128)
            ->assertJsonPath('fecha', fn (string $fecha): bool => str_contains($fecha, 'T'));
    }

    public function test_generar_returns_three_files_and_saves_only_public_material(): void
    {
        $datos = $this->datosAdmin();

        $response = $this->postJson('/api/admin/certificado', $datos);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mensaje', 'Certificado de administrador generado.')
            ->assertJsonStructure([
                'archivos' => ['llave_privada', 'llave_publica', 'certificado'],
            ]);

        $archivos = $response->json('archivos');
        $privada = base64_decode($archivos['llave_privada'], true);
        $publica = base64_decode($archivos['llave_publica'], true);
        $certificado = base64_decode($archivos['certificado'], true);

        $this->assertStringContainsString('PRIVATE KEY', $privada);
        $this->assertStringContainsString('PUBLIC KEY', $publica);
        $this->assertSame(1, openssl_x509_verify($certificado, $certificado));

        $parse = $this->parsearCertificado($certificado);

        $this->assertSame($parse['subject'], $parse['issuer']);
        $this->assertSame($datos['nombre'], $parse['subject']['CN']);
        $this->assertStringContainsString('CA:TRUE', $parse['info']['extensions']['basicConstraints']);

        $this->assertDatabaseCount('administrador', 1);
        $this->assertDatabaseCount('certificado', 1);
        $this->assertDatabaseHas('administrador', $datos);
        $this->assertDatabaseHas('certificado', [
            'tipo' => Certificado::TIPO_ADMIN,
            'vigente' => true,
        ]);

        $registro = Certificado::query()->sole();
        $this->assertSame($certificado, $registro->certificado_pem);
        $this->assertSame($publica, $registro->llave_publica_pem);
        $this->assertStringNotContainsString('PRIVATE', $registro->certificado_pem.$registro->llave_publica_pem);
        $this->assertSame(128, strlen($registro->huella));
    }

    public function test_regenerar_marks_previous_certificate_inactive_and_reuses_admin_row(): void
    {
        $this->postJson('/api/admin/certificado', $this->datosAdmin('Admin Original'))->assertOk();
        $anterior = Certificado::query()->sole();
        $administrador = Administrador::query()->sole();

        $this->postJson('/api/admin/certificado', $this->datosAdmin('Admin Nuevo'))->assertOk();

        $this->assertDatabaseCount('administrador', 1);
        $this->assertDatabaseCount('certificado', 2);
        $this->assertDatabaseHas('administrador', [
            'id' => $administrador->id,
            'nombre' => 'Admin Nuevo',
        ]);
        $this->assertDatabaseHas('certificado', [
            'id' => $anterior->id,
            'vigente' => false,
        ]);
        $this->assertSame(1, Certificado::query()->where('vigente', true)->count());
    }

    public function test_invalid_data_returns_422_with_validation_message(): void
    {
        $response = $this->postJson('/api/admin/certificado', []);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'Escribe el nombre del administrador.');
        $this->assertDatabaseCount('administrador', 0);
        $this->assertDatabaseCount('certificado', 0);
    }

    public function test_nombre_de_mas_de_64_caracteres_returns_422_without_saving(): void
    {
        $response = $this->postJson('/api/admin/certificado', $this->datosAdmin(str_repeat('a', 65)));

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'El nombre no puede tener más de 64 caracteres (límite del estándar de certificados).');
        $this->assertDatabaseCount('administrador', 0);
        $this->assertDatabaseCount('certificado', 0);
    }

    public function test_organizacion_de_mas_de_64_caracteres_returns_422_without_saving(): void
    {
        $datos = $this->datosAdmin();
        $datos['organizacion'] = str_repeat('a', 65);

        $response = $this->postJson('/api/admin/certificado', $datos);

        $response->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('mensaje', 'La organización no puede tener más de 64 caracteres (límite del estándar de certificados).');
        $this->assertDatabaseCount('administrador', 0);
        $this->assertDatabaseCount('certificado', 0);
    }
}
