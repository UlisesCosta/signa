<?php

namespace App\Firma;

use InvalidArgumentException;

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
     * El emisor debe traer su certificado y su llave privada (esta última cargada
     * temporalmente por quien llama, que se encarga de descartarla al terminar).
     *
     * @param FirmaElectronicaAdmin|null $emisor Administrador que emite (firma) el certificado.
     * @return string Certificado firmado por el administrador, en PEM.
     *
     * @throws InvalidArgumentException Si falta el emisor o su llave no corresponde a su certificado.
     */
    public function generarCertificado(?FirmaElectronicaAdmin $emisor = null): string
    {
        if ($emisor === null) {
            throw new InvalidArgumentException('Se requiere el administrador que emite el certificado.');
        }

        if (!$emisor->llaveCoincideConCertificado()) {
            throw new InvalidArgumentException('La llave privada del administrador no corresponde a su certificado.');
        }

        return $this->emitirCertificado(self::EXTENSIONES_USUARIO, $emisor);
    }
}
