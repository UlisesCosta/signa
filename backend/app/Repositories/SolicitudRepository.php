<?php

namespace App\Repositories;

use App\Models\SolicitudEmpleo;
use BadMethodCallException;
use Illuminate\Support\Collection;

/**
 * Capa de datos de las solicitudes de empleo.
 *
 * Los métodos están vacíos a propósito: la implementación real es de Ulises
 * (T3.1 y T3.5). Mientras tanto, lanzan BadMethodCallException.
 */
class SolicitudRepository
{
    public function guardarSolicitud(array $datos): SolicitudEmpleo
    {
        throw new BadMethodCallException('SolicitudRepository::guardarSolicitud() lo implementa Ulises en T3.1.');
    }

    /**
     * Lista las solicitudes con sus dos verificaciones (firma y cadena).
     *
     * @return Collection<int, SolicitudEmpleo>
     */
    public function listarSolicitudes(): Collection
    {
        throw new BadMethodCallException('SolicitudRepository::listarSolicitudes() lo implementa Ulises en T3.5.');
    }
}
