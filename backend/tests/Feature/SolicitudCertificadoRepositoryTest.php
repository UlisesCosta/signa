<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Certificado;
use App\Models\SolicitudCertificado;
use App\Repositories\SolicitudCertificadoRepository;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SolicitudCertificadoRepositoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array{nombre: string, organizacion: string, correo: string, csr_pem: string}
     */
    private function datos(string $correo = 'ana@tuxtla.tecnm.mx'): array
    {
        return [
            'nombre' => 'Ana Torres',
            'organizacion' => 'Recursos Humanos',
            'correo' => $correo,
            'csr_pem' => '-----BEGIN CERTIFICATE REQUEST-----',
        ];
    }

    /**
     * Certificado mínimo para satisfacer la llave foránea de marcarFirmado().
     */
    private function certificadoDeRelleno(): Certificado
    {
        $administrador = Administrador::create([
            'nombre' => 'Admin',
            'organizacion' => 'Sistemas',
            'correo' => 'admin@tuxtla.tecnm.mx',
        ]);

        return Certificado::create([
            'tipo' => Certificado::TIPO_ADMIN,
            'emisor_id' => $administrador->id,
            'certificado_pem' => '-----BEGIN CERTIFICATE-----',
            'llave_publica_pem' => '-----BEGIN PUBLIC KEY-----',
            'huella' => str_repeat('a', 128),
            'vigente' => true,
        ]);
    }

    public function test_crear_solicitud_genera_un_folio_unico_y_la_deja_pendiente(): void
    {
        $repositorio = app(SolicitudCertificadoRepository::class);

        $primera = $repositorio->crearSolicitud($this->datos());
        $segunda = $repositorio->crearSolicitud($this->datos('otra@tuxtla.tecnm.mx'));

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $primera->folio);
        $this->assertNotSame($primera->folio, $segunda->folio);
        $this->assertSame(SolicitudCertificado::ESTADO_PENDIENTE, $primera->estado);
        $this->assertNull($primera->certificado_id);
        $this->assertModelExists($primera);
        $this->assertModelExists($segunda);
    }

    public function test_buscar_por_folio_y_obtener_devuelven_la_solicitud(): void
    {
        $repositorio = app(SolicitudCertificadoRepository::class);
        $solicitud = $repositorio->crearSolicitud($this->datos());

        $this->assertTrue($solicitud->is($repositorio->buscarPorFolio($solicitud->folio)));
        $this->assertTrue($solicitud->is($repositorio->obtener($solicitud->id)));
        $this->assertNull($repositorio->buscarPorFolio('folio-inexistente'));
        $this->assertNull($repositorio->obtener(PHP_INT_MAX));
    }

    public function test_listar_pendientes_excluye_firmadas_y_ordena_por_id(): void
    {
        $repositorio = app(SolicitudCertificadoRepository::class);
        $primera = $repositorio->crearSolicitud($this->datos('uno@tuxtla.tecnm.mx'));
        $segunda = $repositorio->crearSolicitud($this->datos('dos@tuxtla.tecnm.mx'));
        $tercera = $repositorio->crearSolicitud($this->datos('tres@tuxtla.tecnm.mx'));
        $certificado = $this->certificadoDeRelleno();

        $repositorio->marcarFirmado($segunda, $certificado->id);

        $this->assertSame(
            [$primera->id, $tercera->id],
            $repositorio->listarPendientes()->pluck('id')->all(),
        );

        $segunda->refresh();
        $this->assertSame(SolicitudCertificado::ESTADO_FIRMADO, $segunda->estado);
        $this->assertSame($certificado->id, $segunda->certificado_id);
    }
}
