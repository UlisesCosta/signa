<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronica;
use App\Firma\FirmaElectronicaUser;
use App\Firma\TextoCanonico;
use App\Models\SolicitudEmpleo;
use App\Repositories\SolicitudRepository;
use App\Repositories\UsuarioRepository;
use Throwable;

/**
 * Lógica de las solicitudes de empleo (T4.2 y T4.3).
 *
 * El usuario firma los datos del formulario con su llave privada y adjunta su
 * certificado. La llave privada solo vive en memoria durante la operación y se
 * descarta; nunca se persiste.
 *
 * El resultado de las verificaciones no se expone al usuario: la respuesta es
 * siempre neutra. El detalle queda reservado al administrador (GET /api/solicitudes).
 */
class SolicitudEmpleoService
{
    public function __construct(
        private readonly SolicitudRepository $solicitudes,
        private readonly UsuarioRepository $usuarios,
    ) {}

    /**
     * Registra una solicitud de empleo: valida la llave contra el certificado,
     * firma los datos y guarda la evidencia (datos, firma y certificado).
     *
     * Cualquier fallo se traduce a un error genérico, sin revelar la causa.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws ApiException ERROR_SOLICITUD
     */
    public function registrar(array $datos, string $llavePrivadaPem, string $certificadoPem): SolicitudEmpleo
    {
        try {
            $firma = $this->firmar($llavePrivadaPem, $certificadoPem, $datos);

            $certificado = $this->usuarios->buscarCertificadoPorHuella(
                FirmaElectronica::huellaDe($certificadoPem),
            );

            if ($certificado === null) {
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
        } catch (Throwable) {
            throw $this->errorGenerico();
        }
    }

    /**
     * Valida la llave contra el certificado y firma los datos (SHA-512, hex).
     * La llave privada solo vive en memoria durante la operación.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws ApiException ERROR_SOLICITUD
     */
    private function firmar(string $llavePrivadaPem, string $certificadoPem, array $datos): string
    {
        $firmante = new FirmaElectronicaUser;
        $firmante->setLlavePrivada($llavePrivadaPem);
        $firmante->setCertificado($certificadoPem);

        try {
            if (! $firmante->llaveCoincideConCertificado()) {
                throw $this->errorGenerico();
            }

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
