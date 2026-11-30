<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronicaUser;
use App\Models\SolicitudCertificado;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use Throwable;

/**
 * Certificado de usuario por folio (T2.1 y T2.2).
 *
 * Paso 1 (solicitar): el usuario manda sus datos; aquí se generan sus llaves y su
 * CSR, se guarda solo el CSR (llave pública + datos) como solicitud pendiente y se
 * devuelve el folio junto con las dos llaves del usuario. La llave privada se
 * descarta de la memoria al terminar y nunca se escribe en BD, disco ni logs.
 *
 * Paso 2 (descargar): con el folio y el nombre/correo se entrega el certificado que
 * el admin ya firmó (T3.8). El folio caduca al primer uso.
 *
 * Reemplaza al servicio del flujo de un solo paso (que pedía la llave del admin).
 */
class CertificadoUsuarioService
{
    public function __construct(
        private readonly SolicitudCertificadoRepository $solicitudes,
        private readonly AdminRepository $admins,
    ) {}

    /**
     * Genera llaves y CSR del usuario, guarda la solicitud pendiente y devuelve el folio.
     *
     * @param  array{nombre: string, organizacion: string, correo: string}  $datos
     * @return array{folio: string, archivos: array{llave_privada: string, llave_publica: string}} Archivos en base64.
     *
     * @throws ApiException SIN_CERT_ADMIN | ERROR_CRIPTO
     */
    public function solicitar(array $datos): array
    {
        if (! $this->admins->existeCertificadoAdmin()) {
            throw new ApiException(
                'SIN_CERT_ADMIN',
                'Todavía no existe un certificado de administrador. El administrador debe generarlo desde su panel antes de que puedas solicitar tu certificado.',
                400,
            );
        }

        $usuario = new FirmaElectronicaUser($datos['nombre'], $datos['organizacion'], $datos['correo']);

        try {
            $usuario->generarLlaves();
            $csr = $usuario->crearCsr();

            $archivos = [
                'llave_privada' => base64_encode($usuario->getLlavePrivada()),
                'llave_publica' => base64_encode($usuario->getLlavePublica()),
            ];
        } catch (Throwable) {
            throw new ApiException(
                'ERROR_CRIPTO',
                'No se pudo generar tu par de llaves. Intenta de nuevo; si el problema continúa, avisa al equipo.',
                500,
            );
        } finally {
            // La llave privada solo viaja en la respuesta; el servidor no se queda con ella.
            $usuario->setLlavePrivada(null);
        }

        // Se guarda después de generar: si la BD falla, el usuario no recibe llaves de un folio inexistente.
        $solicitud = $this->solicitudes->crearSolicitud([
            'nombre' => $datos['nombre'],
            'organizacion' => $datos['organizacion'],
            'correo' => $datos['correo'],
            'csr_pem' => $csr,
        ]);

        return [
            'folio' => $solicitud->folio,
            'archivos' => $archivos,
        ];
    }

    /**
     * Entrega el certificado firmado y caduca el folio.
     *
     * El orden de las comprobaciones importa: primero que folio y datos coincidan
     * (con un único error genérico, para no revelar si un folio existe) y solo
     * después se informa del estado (usado o pendiente).
     *
     * @return array{certificado: string} Certificado en base64.
     *
     * @throws ApiException FOLIO_INVALIDO | FOLIO_CADUCADO | SOLICITUD_PENDIENTE | CERTIFICADO_NO_DISPONIBLE | CERTIFICADO_NO_VIGENTE
     */
    public function descargar(string $folio, string $nombre, string $correo): array
    {
        $solicitud = $this->solicitudes->buscarPorFolio($folio);

        if ($solicitud === null || ! $this->coincide($solicitud, $nombre, $correo)) {
            throw new ApiException(
                'FOLIO_INVALIDO',
                'El folio no existe o los datos no coinciden. Revisa el folio y escribe tu nombre y tu correo tal como los capturaste al solicitar el certificado.',
                404,
            );
        }

        if ($solicitud->descargado_en !== null) {
            throw $this->folioCaducado();
        }

        if ($solicitud->estado !== SolicitudCertificado::ESTADO_FIRMADO) {
            throw new ApiException(
                'SOLICITUD_PENDIENTE',
                'Tu certificado todavía no ha sido firmado por el administrador. Vuelve a intentarlo más tarde con el mismo folio.',
                409,
            );
        }

        $certificado = $solicitud->certificado;
        if ($certificado === null) {
            throw new ApiException(
                'CERTIFICADO_NO_DISPONIBLE',
                'Tu solicitud aparece como firmada, pero no se encontró el certificado. Avisa al administrador.',
                500,
            );
        }

        // La firma del certificado sigue siendo matemáticamente válida, pero el
        // ancla de la cadena cambió: un archivo así ya no sirve para firmar.
        // No se consume el folio: el usuario puede reusarlo si el admin
        // vuelve a firmarlo, pero esta rama no ofrece ese re-firmado.
        if (! $certificado->vigente) {
            throw new ApiException(
                'CERTIFICADO_NO_VIGENTE',
                'El administrador regeneró su llave después de firmar tu certificado, así que ese certificado ya no sirve. Solicita un certificado nuevo para obtener uno firmado con la llave vigente.',
                409,
            );
        }

        // Atómico: si dos descargas llegan a la vez, solo una gana el folio.
        if (! $this->solicitudes->marcarDescargado($solicitud)) {
            throw $this->folioCaducado();
        }

        return ['certificado' => base64_encode($certificado->certificado_pem)];
    }

    private function folioCaducado(): ApiException
    {
        return new ApiException(
            'FOLIO_CADUCADO',
            'Este folio ya se usó para descargar el certificado y no se puede reutilizar. Si lo perdiste, solicita uno nuevo.',
            410,
        );
    }

    /**
     * Compara nombre y correo con los de la solicitud, sin distinguir mayúsculas
     * ni espacios de más (un correo o un nombre mal capitalizado no debe bloquear).
     */
    private function coincide(SolicitudCertificado $solicitud, string $nombre, string $correo): bool
    {
        return $this->normalizar($solicitud->nombre) === $this->normalizar($nombre)
            && $this->normalizar($solicitud->correo) === $this->normalizar($correo);
    }

    private function normalizar(string $texto): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto));
    }
}
