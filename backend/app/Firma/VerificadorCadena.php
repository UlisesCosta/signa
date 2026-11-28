<?php

namespace App\Firma;

use Throwable;

/**
 * Verifica la cadena de confianza de una firma.
 *
 * Responde dos preguntas por separado:
 *  1. ¿La firma es válida contra el certificado que la acompaña?
 *  2. ¿Ese certificado fue emitido por el administrador vigente?
 *
 * Son comprobaciones independientes: tras rotar las llaves del administrador,
 * una solicitud vieja conserva (1) en verdadero pero (2) pasa a falso.
 */
class VerificadorCadena
{
    /**
     * Valida la firma contra el certificado adjunto.
     *
     * @param string $datos          Datos firmados (texto plano).
     * @param string $firma          Firma a validar (hexadecimal, SHA-512).
     * @param string $certificadoPem Certificado del usuario (PEM).
     */
    public function verificarFirma(string $datos, string $firma, string $certificadoPem): bool
    {
        $verificador = new FirmaElectronicaUser();
        $verificador->setCertificado($certificadoPem);

        return $verificador->verificar($datos, $firma);
    }

    /**
     * Valida que el certificado fue emitido por el administrador.
     *
     * Es verdadero solo si pasan los 3 chequeos de inspeccionarCadena().
     *
     * @param string $certificadoPem      Certificado del usuario (PEM).
     * @param string $certificadoAdminPem Certificado vigente del administrador (PEM).
     */
    public function verificarCadena(string $certificadoPem, string $certificadoAdminPem): bool
    {
        return !in_array(false, $this->inspeccionarCadena($certificadoPem, $certificadoAdminPem), true);
    }

    /**
     * Resultado de cada chequeo de la cadena, para mostrar el detalle en la revisión.
     *
     * @return array{raiz_valida: bool, firmado_por_admin: bool, vigente: bool}
     *   - raiz_valida:       el certificado del admin es válido contra sí mismo.
     *   - firmado_por_admin: el certificado del usuario fue firmado por el admin.
     *   - vigente:           ambos certificados están dentro de su periodo de vigencia.
     */
    public function inspeccionarCadena(string $certificadoPem, string $certificadoAdminPem): array
    {
        return [
            'raiz_valida' => $this->firmadoPor($certificadoAdminPem, $certificadoAdminPem),
            'firmado_por_admin' => $this->firmadoPor($certificadoPem, $certificadoAdminPem),
            'vigente' => $this->estaVigente($certificadoPem) && $this->estaVigente($certificadoAdminPem),
        ];
    }

    /**
     * ¿El certificado fue firmado con la llave del firmante? (openssl_x509_verify)
     */
    private function firmadoPor(string $certificadoPem, string $firmantePem): bool
    {
        try {
            return openssl_x509_verify($certificadoPem, $firmantePem) === 1;
        } catch (Throwable) {
            // Un PEM ilegible no es una cadena válida; no es un error del sistema.
            return false;
        }
    }

    /**
     * ¿Hoy está dentro del periodo de validez del certificado?
     */
    private function estaVigente(string $certificadoPem): bool
    {
        $datos = openssl_x509_parse($certificadoPem);
        if ($datos === false) {
            return false;
        }

        $ahora = time();

        return $ahora >= $datos['validFrom_time_t'] && $ahora <= $datos['validTo_time_t'];
    }
}
