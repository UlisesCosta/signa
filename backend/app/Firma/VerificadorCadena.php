<?php

namespace App\Firma;

use BadMethodCallException;

/**
 * Verifica la cadena de confianza de una firma.
 *
 * Responde dos preguntas por separado:
 *  1. ¿La firma es válida contra el certificado que la acompaña?
 *  2. ¿Ese certificado fue emitido por el administrador vigente?
 *
 * La implementación real es de Adrik (T1.5).
 */
class VerificadorCadena
{
    /**
     * Valida la firma contra el certificado adjunto.
     *
     * @param string $datos          Datos firmados (texto plano).
     * @param string $firma          Firma a validar.
     * @param string $certificadoPem Certificado del usuario (PEM).
     */
    public function verificarFirma(string $datos, string $firma, string $certificadoPem): bool
    {
        throw new BadMethodCallException('verificarFirma() lo implementa Adrik en T1.5.');
    }

    /**
     * Valida que el certificado fue emitido por el administrador.
     *
     * @param string $certificadoPem      Certificado del usuario (PEM).
     * @param string $certificadoAdminPem Certificado vigente del administrador (PEM).
     */
    public function verificarCadena(string $certificadoPem, string $certificadoAdminPem): bool
    {
        throw new BadMethodCallException('verificarCadena() lo implementa Adrik en T1.5.');
    }
}
