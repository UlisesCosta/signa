<?php

namespace App\Repositories;

use App\Models\SolicitudEmpleo;
use Illuminate\Support\Collection;

/**
 * Capa de datos de las solicitudes de empleo.
 *
 * Guarda la evidencia de la firma (datos, firma y certificado adjunto) y
 * devuelve el listado con el usuario y el certificado ya cargados para que la
 * revisión no haga consultas por cada fila.
 */
class SolicitudRepository
{
    public function guardarSolicitud(array $datos): SolicitudEmpleo
    {
        return SolicitudEmpleo::create($datos);
    }

    /**
     * Lista las solicitudes con sus dos verificaciones (firma y cadena).
     *
     * @return Collection<int, SolicitudEmpleo>
     */
    public function listarSolicitudes(): Collection
    {
        return SolicitudEmpleo::query()
            ->with(['usuario', 'certificado'])
            ->orderByDesc('id')
            ->get();
    }
}
