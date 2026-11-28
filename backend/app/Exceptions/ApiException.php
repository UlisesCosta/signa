<?php

namespace App\Exceptions;

use Exception;

/**
 * Excepción de negocio de la API.
 *
 * Se traduce al formato unificado de errores:
 *   { "ok": false, "codigo": "...", "mensaje": "..." }
 *
 * Lánzala con `throw new ApiException('SIN_CERT_ADMIN', 'No hay certificado de administrador')`.
 */
class ApiException extends Exception
{
    public function __construct(
        private readonly string $codigo,
        string $mensaje,
        private readonly int $estadoHttp = 400,
    ) {
        parent::__construct($mensaje);
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getMensaje(): string
    {
        return $this->getMessage();
    }

    public function getEstadoHttp(): int
    {
        return $this->estadoHttp;
    }
}
