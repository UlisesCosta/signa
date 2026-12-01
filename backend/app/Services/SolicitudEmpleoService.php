<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronica;
use App\Firma\FirmaElectronicaUser;
use App\Firma\TextoCanonico;
use App\Models\SolicitudEmpleo;
use App\Repositories\SolicitudRepository;
use App\Repositories\UsuarioRepository;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Lógica de las solicitudes de empleo (T4.2 y T4.3).
 *
 * El usuario firma los datos del formulario con su llave privada y adjunta su
 * certificado. La llave privada solo vive en memoria durante la operación y se
 * descarta; nunca se persiste.
 *
 * La solicitud se guarda aunque la verificación resulte inválida (llave que no
 * coincide, certificado no vigente): el detalle lo revisa únicamente el
 * administrador. Al usuario se le responde siempre de forma neutra.
 */
class SolicitudEmpleoService
{
    public function __construct(
        private readonly SolicitudRepository $solicitudes,
        private readonly UsuarioRepository $usuarios,
    ) {}

    /**
     * Registra una solicitud de empleo: firma los datos y guarda la evidencia
     * (datos, firma y certificado).
     *
     * Solo se rechaza cuando el archivo no es procesable (llave/certificado
     * ilegible) o el certificado es desconocido. Cualquier fallo se traduce a un
     * error genérico, sin revelar la causa.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws ApiException ERROR_SOLICITUD
     */
    public function registrar(array $datos, string $llavePrivadaPem, string $certificadoPem): SolicitudEmpleo
    {
        try {
            $firma = $this->firmar($llavePrivadaPem, $datos);

            $huella = FirmaElectronica::huellaDe($certificadoPem);
            $certificado = $this->usuarios->buscarCertificadoUsuarioPorHuella($huella);

            if ($certificado === null) {
                Log::warning('Solicitud de empleo no procesable: certificado desconocido.', ['huella' => $huella]);
                throw $this->errorGenerico();
            }

            return $this->solicitudes->guardarSolicitud([
                'usuario_id' => $certificado->usuario_id,
                'datos' => $datos,
                'firma' => $firma,
                'certificado_id' => $certificado->id,
                'fecha' => now(),
            ]);
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Solicitud de empleo no procesable.', ['error' => $e->getMessage()]);
            throw $this->errorGenerico();
        }
    }

    /**
     * Firma los datos de la solicitud con la llave privada (SHA-512, hex).
     * Usa TextoCanonico, la misma serialización que la revisión (SolicitudService),
     * para que la firma sea verificable. La llave solo vive en memoria.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws \JsonException Si los datos no se pueden serializar.
     */
    private function firmar(string $llavePrivadaPem, array $datos): string
    {
        $firmante = new FirmaElectronicaUser;
        $firmante->setLlavePrivada($llavePrivadaPem);

        try {
            return $firmante->firmar(TextoCanonico::serializar($datos));
        } finally {
            $firmante->setLlavePrivada(null);
        }
    }

    private function errorGenerico(): ApiException
    {
        return new ApiException(
            'ERROR_SOLICITUD',
            'No fue posible enviar la solicitud. Inténtalo nuevamente.',
        );
    }
}
