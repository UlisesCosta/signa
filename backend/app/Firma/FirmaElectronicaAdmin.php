<?php

namespace App\Firma;

use BadMethodCallException;

/**
 * Firma electrónica del administrador.
 *
 * Actúa como autoridad certificadora: su certificado es autofirmado. Los
 * certificados de usuario se validan contra la llave pública de este certificado.
 */
class FirmaElectronicaAdmin extends FirmaElectronica
{
    /**
     * Genera el certificado autofirmado del administrador.
     *
     * La implementación real es de Adrik (T1.2).
     *
     * @return string Certificado autofirmado en PEM.
     */
    public function generarCertificado(): string
    {
        throw new BadMethodCallException('generarCertificado() del admin lo implementa Adrik en T1.2.');
    }
}
