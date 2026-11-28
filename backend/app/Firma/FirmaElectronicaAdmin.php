<?php

namespace App\Firma;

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
     * Requiere que las llaves ya estén cargadas (generarLlaves()). El certificado
     * queda marcado como CA y vigente 1825 días.
     *
     * @return string Certificado autofirmado en PEM.
     */
    public function generarCertificado(): string
    {
        return $this->emitirCertificado(self::EXTENSIONES_CA);
    }
}
