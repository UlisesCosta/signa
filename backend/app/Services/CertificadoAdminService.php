<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronicaAdmin;
use App\Models\Certificado;
use App\Repositories\AdminRepository;
use App\Repositories\UsuarioRepository;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Certificado del administrador (T3.2 a T3.4).
 *
 * El administrador es la autoridad certificadora: genera su par de llaves y un
 * certificado autofirmado, descarga los tres archivos y el servidor guarda SOLO
 * el certificado y la llave pública. La llave privada se devuelve una vez y se
 * descarta de la memoria de trabajo; nunca se escribe a disco ni a la base.
 *
 * Al regenerar, el certificado anterior pasa a no vigente y se invalidan todos
 * los certificados de usuario emitidos: toda la cadena de confianza depende de
 * la llave original del administrador.
 */
class CertificadoAdminService
{
    public function __construct(
        private readonly AdminRepository $admins,
        private readonly UsuarioRepository $usuarios,
    ) {}

    /**
     * Estado del panel: si ya hay certificado vigente y los datos del admin.
     *
     * @return array{existe: bool, administrador?: array{nombre: string, organizacion: string, correo: string}, huella?: string, fecha?: string|null}
     */
    public function estado(): array
    {
        if (! $this->admins->existeCertificadoAdmin()) {
            return ['existe' => false];
        }

        $certificado = $this->admins->obtenerCertificadoAdminVigente();
        $administrador = $this->admins->obtenerAdministrador();

        return [
            'existe' => true,
            'administrador' => $administrador === null ? null : [
                'nombre' => $administrador->nombre,
                'organizacion' => $administrador->organizacion,
                'correo' => $administrador->correo,
            ],
            'huella' => $certificado?->huella,
            'fecha' => $certificado?->fecha?->toIso8601String(),
        ];
    }

    /**
     * Genera (o regenera) las llaves y el certificado autofirmado del admin.
     *
     * @param  array{nombre: string, organizacion: string, correo: string}  $datos
     * @return array{llave_privada: string, llave_publica: string, certificado: string} Archivos en base64.
     *
     * @throws ApiException ERROR_CRIPTO
     */
    public function generar(array $datos): array
    {
        $admin = new FirmaElectronicaAdmin($datos['nombre'], $datos['organizacion'], $datos['correo']);

        try {
            $admin->generarLlaves();
            $admin->generarCertificado();

            $archivos = [
                'llave_privada' => base64_encode($admin->getLlavePrivada()),
                'llave_publica' => base64_encode($admin->getLlavePublica()),
                'certificado' => base64_encode($admin->getCertificado()),
            ];

            $registro = [
                'tipo' => Certificado::TIPO_ADMIN,
                'certificado_pem' => $admin->getCertificado(),
                'llave_publica_pem' => $admin->getLlavePublica(),
                'huella' => $admin->calcularHuella(),
                'vigente' => true,
            ];
        } catch (RuntimeException) {
            throw new ApiException(
                'ERROR_CRIPTO',
                'No se pudo generar el certificado de administrador. Intenta de nuevo; si el problema continúa, avisa al equipo.',
                500,
            );
        } finally {
            // La llave privada del admin no sobrevive a esta operación.
            $admin->setLlavePrivada(null);
        }

        $this->guardar($datos, $registro);

        return $archivos;
    }

    /**
     * Guarda el administrador y su certificado en una transacción.
     *
     * Reutiliza la fila del administrador (es único) y marca el certificado
     * anterior como no vigente antes de insertar el nuevo. Los certificados de
     * usuario emitidos con la llave anterior también quedan no vigentes: la
     * cadena de confianza se reconstruye desde cero.
     *
     * @param  array{nombre: string, organizacion: string, correo: string}  $datos
     * @param  array{tipo: string, certificado_pem: string, llave_publica_pem: string, huella: string, vigente: bool}  $registro
     */
    private function guardar(array $datos, array $registro): void
    {
        DB::transaction(function () use ($datos, $registro): void {
            $administrador = $this->admins->obtenerAdministrador();

            $administrador = $administrador === null
                ? $this->admins->crearAdministrador($datos)
                : $this->admins->actualizarAdministrador($administrador, $datos);

            // Se consulta antes de guardar el nuevo, para no confundirlos.
            $anterior = $this->admins->obtenerCertificadoAdminVigente();

            $this->admins->guardarCertificado($registro + ['emisor_id' => $administrador->id]);

            if ($anterior !== null) {
                $this->admins->marcarCertificadoNoVigente($anterior);
            }

            // Ningún certificado de usuario emitido con la llave anterior sigue
            // siendo confiable: el ancla de la cadena cambió.
            $this->usuarios->marcarCertificadosUsuarioNoVigentes();
        });
    }
}
