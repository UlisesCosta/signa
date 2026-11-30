<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronica;
use App\Firma\FirmaElectronicaAdmin;
use App\Models\Certificado;
use App\Models\SolicitudCertificado;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\UsuarioRepository;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Solicitudes de certificado (flujo por folio) — T3.7 y T3.8.
 *
 * El usuario solicita un certificado y recibe un folio (T2.1); aquí el admin
 * lista las pendientes y firma cada CSR con su llave privada, que llega como
 * archivo en la petición, se usa en memoria y se descarta al terminar. Nunca se
 * guarda una llave privada.
 */
class SolicitudCertificadoService
{
    public function __construct(
        private readonly SolicitudCertificadoRepository $solicitudes,
        private readonly AdminRepository $admins,
        private readonly UsuarioRepository $usuarios,
    ) {}

    /**
     * Solicitudes de certificado pendientes de firma.
     *
     * @return array{solicitudes: array<int, array<string, mixed>>}
     */
    public function listarPendientes(): array
    {
        return [
            'solicitudes' => $this->solicitudes->listarPendientes()
                ->map(fn (SolicitudCertificado $solicitud): array => [
                    'id' => $solicitud->id,
                    'nombre' => $solicitud->nombre,
                    'organizacion' => $solicitud->organizacion,
                    'correo' => $solicitud->correo,
                    'estado' => $solicitud->estado,
                    'fecha' => $solicitud->fecha?->toIso8601String(),
                    // true cuando el folio ya estaba firmado y hay que firmarlo de
                    // nuevo porque su certificado quedó no vigente.
                    'refirma' => $solicitud->estado === SolicitudCertificado::ESTADO_FIRMADO,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Firma el CSR de una solicitud pendiente y guarda el certificado.
     *
     * @param  string  $llaveAdminPem  Contenido de la llave privada del admin (del request).
     * @return array{mensaje: string, certificado_id: int, folio: string}
     *
     * @throws ApiException SOLICITUD_NO_ENCONTRADA | SOLICITUD_YA_FIRMADA | SIN_CERT_ADMIN | LLAVE_ADMIN_INVALIDA | ERROR_CRIPTO
     */
    public function firmar(int $id, string $llaveAdminPem): array
    {
        $solicitud = $this->solicitudes->obtener($id);

        if ($solicitud === null) {
            throw new ApiException('SOLICITUD_NO_ENCONTRADA', 'La solicitud de certificado no existe.', 404);
        }

        if ($solicitud->estado !== SolicitudCertificado::ESTADO_PENDIENTE && ! $this->puedeRefirmarse($solicitud)) {
            throw new ApiException('SOLICITUD_YA_FIRMADA', $this->mensajeYaFirmada($solicitud), 422);
        }

        $certificadoAdmin = $this->admins->obtenerCertificadoAdminVigente();

        if ($certificadoAdmin === null) {
            throw new ApiException(
                'SIN_CERT_ADMIN',
                'Todavía no existe un certificado de administrador. El administrador debe generarlo desde su panel antes de poder firmar certificados de usuario.',
            );
        }

        $emisor = new FirmaElectronicaAdmin;
        $emisor->setCertificado($certificadoAdmin->certificado_pem);
        $emisor->setLlavePrivada($llaveAdminPem);

        try {
            if (! $emisor->llaveCoincideConCertificado()) {
                throw new ApiException(
                    'LLAVE_ADMIN_INVALIDA',
                    'La llave privada del administrador no es válida o no corresponde al certificado de administrador vigente. Verifica que sea el archivo descargado al generarlo.',
                    422,
                );
            }

            $certificadoPem = $emisor->firmarCsrUsuario($solicitud->csr_pem);

            $registro = [
                'tipo' => Certificado::TIPO_USUARIO,
                'emisor_id' => $certificadoAdmin->emisor_id,
                'certificado_pem' => $certificadoPem,
                'llave_publica_pem' => FirmaElectronica::extraerLlavePublicaDeCsr($solicitud->csr_pem),
                'huella' => FirmaElectronica::huellaDe($certificadoPem),
                'vigente' => true,
            ];
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable) {
            // Un CSR ilegible puede llegar como RuntimeException o como
            // ErrorException (Laravel convierte el warning de OpenSSL).
            throw new ApiException(
                'ERROR_CRIPTO',
                'No se pudo firmar el certificado. Intenta de nuevo; si el problema continúa, avisa al equipo.',
                500,
            );
        } finally {
            // La llave privada del admin no sobrevive a esta operación.
            $emisor->setLlavePrivada(null);
        }

        $certificado = $this->guardar($solicitud, $registro);

        return [
            'mensaje' => 'Certificado firmado correctamente.',
            'certificado_id' => $certificado->id,
            'folio' => $solicitud->folio,
        ];
    }

    /**
     * ¿El folio se puede volver a firmar?
     *
     * Solo si ya estaba firmado pero su certificado dejó de ser vigente (el
     * administrador rotó su llave) y el usuario nunca lo descargó: en ese caso no
     * recibió nada, el folio sigue activo y no hay razón para hacerlo empezar de
     * nuevo. Un folio ya descargado no se reabre.
     */
    private function puedeRefirmarse(SolicitudCertificado $solicitud): bool
    {
        return $solicitud->estado === SolicitudCertificado::ESTADO_FIRMADO
            && $solicitud->descargado_en === null
            && $solicitud->certificado !== null
            && ! $solicitud->certificado->vigente;
    }

    private function mensajeYaFirmada(SolicitudCertificado $solicitud): string
    {
        if ($solicitud->descargado_en !== null) {
            return 'Ese folio ya fue usado para descargar el certificado. Si el certificado quedó invalidado, el usuario debe solicitar uno nuevo.';
        }

        return 'La solicitud de certificado ya fue firmada.';
    }

    /**
     * Guarda usuario, certificado y marca la solicitud como firmada (transacción).
     *
     * Reutiliza la fila del usuario por correo (si ya tenía certificado vigente,
     * es una regeneración: el anterior pasa a no vigente).
     */
    private function guardar(SolicitudCertificado $solicitud, array $registro): Certificado
    {
        return DB::transaction(function () use ($solicitud, $registro): Certificado {
            $usuario = $this->usuarios->buscarPorCorreo($solicitud->correo)
                ?? $this->usuarios->crearUsuario([
                    'nombre' => $solicitud->nombre,
                    'organizacion' => $solicitud->organizacion,
                    'correo' => $solicitud->correo,
                ]);

            // Se consulta antes de guardar el nuevo, para no confundirlos.
            $anterior = $this->usuarios->obtenerCertificadoUsuarioVigente($usuario->id);

            $certificado = $this->usuarios->guardarCertificado($registro + ['usuario_id' => $usuario->id]);

            if ($anterior !== null) {
                $this->usuarios->marcarCertificadoNoVigente($anterior);
            }

            $this->solicitudes->marcarFirmado($solicitud, $certificado->id);

            return $certificado;
        });
    }
}
