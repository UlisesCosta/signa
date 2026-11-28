<?php

namespace App\Firma;

use BadMethodCallException;

/**
 * Firma electrónica del usuario.
 *
 * Su certificado no es autofirmado: lo emite (firma) el administrador. Por eso
 * generarCertificado() recibe al emisor como argumento.
 */
class FirmaElectronicaUser extends FirmaElectronica
{
    /**
     * Genera el certificado del usuario firmado por el administrador.
     *
     * La implementación real es de Adrik (T1.3).
     *
     * @param mixed $emisor Administrador que emite (firma) el certificado.
     * @return string Certificado firmado por el administrador, en PEM.
     */
    public function generarCertificado($emisor = null): string
    {
        throw new BadMethodCallException('generarCertificado() del usuario lo implementa Adrik en T1.3.');
    }
}
