<?php

namespace App\Firma;

use BadMethodCallException;

/**
 * Clase base de firma electrónica.
 *
 * Encapsula la identidad del titular (nombre, organización, correo) y el
 * material criptográfico (llave privada, llave pública y certificado) de forma
 * exclusivamente en memoria.
 *
 * IMPORTANTE (regla del README): la llave privada NUNCA se persiste. Solo se
 * genera, se entrega para descarga y se descarta. Esta clase la mantiene en una
 * propiedad privada durante la operación, jamás en BD, disco, logs, sesión o caché.
 */
abstract class FirmaElectronica
{
    private string $nombre = '';

    private string $organizacion = '';

    private string $correo = '';

    private ?string $llavePrivada = null;

    private ?string $llavePublica = null;

    private ?string $certificado = null;

    public function __construct(string $nombre = '', string $organizacion = '', string $correo = '')
    {
        $this->nombre = $nombre;
        $this->organizacion = $organizacion;
        $this->correo = $correo;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function getOrganizacion(): string
    {
        return $this->organizacion;
    }

    public function setOrganizacion(string $organizacion): void
    {
        $this->organizacion = $organizacion;
    }

    public function getCorreo(): string
    {
        return $this->correo;
    }

    public function setCorreo(string $correo): void
    {
        $this->correo = $correo;
    }

    public function getLlavePrivada(): ?string
    {
        return $this->llavePrivada;
    }

    public function setLlavePrivada(?string $llavePrivada): void
    {
        $this->llavePrivada = $llavePrivada;
    }

    public function getLlavePublica(): ?string
    {
        return $this->llavePublica;
    }

    public function setLlavePublica(?string $llavePublica): void
    {
        $this->llavePublica = $llavePublica;
    }

    public function getCertificado(): ?string
    {
        return $this->certificado;
    }

    public function setCertificado(?string $certificado): void
    {
        $this->certificado = $certificado;
    }

    /**
     * Genera el par de llaves (privada y pública) con OpenSSL.
     *
     * La implementación real es de Adrik (T1.1).
     */
    public function generarLlaves(): void
    {
        throw new BadMethodCallException('generarLlaves() lo implementa Adrik en T1.1.');
    }

    /**
     * Firma datos con la llave privada y devuelve la firma.
     *
     * La implementación real es de Adrik (T1.4).
     */
    public function firmar(string $datos): string
    {
        throw new BadMethodCallException('firmar() lo implementa Adrik en T1.4.');
    }

    /**
     * Verifica una firma contra los datos usando la llave pública / certificado.
     *
     * La implementación real es de Adrik (T1.4).
     */
    public function verificar(string $datos, string $firma): bool
    {
        throw new BadMethodCallException('verificar() lo implementa Adrik en T1.4.');
    }

    /**
     * Genera el certificado (autofirmado en el admin, firmado por el admin en el usuario).
     *
     * Cada subclase define la lógica. Implementado por Adrik en T1.2 y T1.3.
     */
    abstract public function generarCertificado();
}
