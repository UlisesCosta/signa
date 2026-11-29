<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Models\Certificado;
use App\Repositories\AdminRepository;
use App\Repositories\UsuarioRepository;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Emisión del certificado de usuario (T2.2 a T2.4).
 *
 * Orquesta: exigir certificado de admin, usar temporalmente la llave privada del
 * admin (llegó como archivo en la petición), generar llaves y certificado del
 * usuario, devolver los 3 archivos y guardar SOLO el certificado y la llave
 * pública. Ninguna llave privada se guarda ni se escribe a disco; las dos que
 * pasan por aquí se descartan de la memoria de trabajo en el bloque finally.
 *
 * Requiere de UsuarioRepository (Ulises, T3.1) el método
 * buscarPorCorreo(string $correo): ?Usuario, para reconocer a un usuario que
 * regenera su certificado y marcar el anterior como no vigente.
 */
class CertificadoUsuarioService
{
    public function __construct(
        private readonly AdminRepository $admins,
        private readonly UsuarioRepository $usuarios,
    ) {
    }

    /**
     * Devuelve el certificado vigente del administrador o falla con SIN_CERT_ADMIN.
     *
     * Se llama antes de validar el formulario: si no hay admin, ese es el
     * problema a explicar, no un archivo faltante.
     *
     * @throws ApiException SIN_CERT_ADMIN
     */
    public function obtenerCertificadoAdmin(): Certificado
    {
        $certificado = $this->admins->obtenerCertificadoAdminVigente();

        if ($certificado === null) {
            throw new ApiException(
                'SIN_CERT_ADMIN',
                'Todavía no existe un certificado de administrador. El administrador debe generarlo desde su panel antes de poder emitir certificados de usuario.',
            );
        }

        return $certificado;
    }

    /**
     * Genera el certificado del usuario firmado por el admin y lo guarda.
     *
     * @param array{nombre: string, organizacion: string, correo: string} $datos
     * @param string $llaveAdminPem Contenido de la llave privada del admin (del request).
     * @return array{llave_privada: string, llave_publica: string, certificado: string} Archivos en base64.
     *
     * @throws ApiException LLAVE_ADMIN_INVALIDA | ERROR_CRIPTO
     */
    public function emitir(array $datos, string $llaveAdminPem, Certificado $certificadoAdmin): array
    {
        $emisor = new FirmaElectronicaAdmin();
        $emisor->setCertificado($certificadoAdmin->certificado_pem);
        $emisor->setLlavePrivada($llaveAdminPem);

        $usuario = new FirmaElectronicaUser($datos['nombre'], $datos['organizacion'], $datos['correo']);

        try {
            if (!$emisor->llaveCoincideConCertificado()) {
                throw new ApiException(
                    'LLAVE_ADMIN_INVALIDA',
                    'La llave privada del administrador no es válida o no corresponde al certificado de administrador vigente. Verifica que sea el archivo que se descargó al generarlo (y que no sea de una generación anterior).',
                    422,
                );
            }

            $usuario->generarLlaves();
            $usuario->generarCertificado($emisor);

            $archivos = [
                'llave_privada' => base64_encode($usuario->getLlavePrivada()),
                'llave_publica' => base64_encode($usuario->getLlavePublica()),
                'certificado' => base64_encode($usuario->getCertificado()),
            ];

            $registro = [
                'tipo' => Certificado::TIPO_USUARIO,
                'emisor_id' => $certificadoAdmin->emisor_id,
                'certificado_pem' => $usuario->getCertificado(),
                'llave_publica_pem' => $usuario->getLlavePublica(),
                'huella' => $usuario->calcularHuella(),
                'vigente' => true,
            ];
        } catch (RuntimeException) {
            throw new ApiException(
                'ERROR_CRIPTO',
                'No se pudo generar el certificado. Intenta de nuevo; si el problema continúa, avisa al equipo.',
                500,
            );
        } finally {
            // Las llaves privadas (la del admin y la del usuario) no sobreviven a esta operación.
            $emisor->setLlavePrivada(null);
            $usuario->setLlavePrivada(null);
        }

        $this->guardar($datos, $registro);

        return $archivos;
    }

    /**
     * Guarda usuario y certificado (solo información pública) en una transacción.
     *
     * Si el correo ya tenía certificado vigente, es una regeneración: el anterior
     * pasa a no vigente (T2.4) y el usuario conserva su historial.
     */
    private function guardar(array $datos, array $registro): void
    {
        DB::transaction(function () use ($datos, $registro): void {
            $usuario = $this->usuarios->buscarPorCorreo($datos['correo'])
                ?? $this->usuarios->crearUsuario($datos);

            // Se consulta antes de guardar el nuevo, para no confundirlos.
            $anterior = $this->usuarios->obtenerCertificadoUsuarioVigente($usuario->id);

            $this->usuarios->guardarCertificado($registro + ['usuario_id' => $usuario->id]);

            if ($anterior !== null) {
                $this->usuarios->marcarCertificadoNoVigente($anterior);
            }
        });
    }
}
