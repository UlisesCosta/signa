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

    /**
     * Firma el CSR de un usuario y devuelve su certificado en PEM.
     *
     * Usa la llave privada y el certificado cargados en esta instancia (el admin
     * es el emisor). La llave privada se descarta después por quien llama (T3.8).
     *
     * @throws LogicException   Si no hay llave privada cargada.
     * @throws RuntimeException Si OpenSSL falla al firmar.
     */
    public function firmarCsrUsuario(string $csrPem): string
    {
        return $this->firmarCsr($csrPem, self::EXTENSIONES_USUARIO);
    }
}
