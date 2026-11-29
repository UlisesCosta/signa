<?php

namespace App\Repositories;

use App\Models\Administrador;
use App\Models\Certificado;

/**
 * Capa de datos del administrador (autoridad certificadora).
 *
 * El administrador es único en el sistema: el primero que se registra es la
 * autoridad certificadora. Los certificados se guardan solo como información
 * pública (PEM, llave pública y huella); nunca llaves privadas.
 */
class AdminRepository
{
    public function obtenerAdministrador(): ?Administrador
    {
        return Administrador::query()->orderBy('id')->first();
    }

    public function crearAdministrador(array $datos): Administrador
    {
        return Administrador::create($datos);
    }

    /**
     * Actualiza los datos del administrador cuando regenera su certificado.
     *
     * El DN del nuevo certificado se arma con estos datos, así que la fila debe
     * reflejarlos para que el estado mostrado en el panel coincida.
     */
    public function actualizarAdministrador(Administrador $administrador, array $datos): Administrador
    {
        $administrador->fill($datos)->save();

        return $administrador;
    }

    /**
     * ¿Hay un certificado de administrador vigente para actuar como ancla de confianza?
     */
    public function existeCertificadoAdmin(): bool
    {
        return Certificado::query()
            ->where('tipo', Certificado::TIPO_ADMIN)
            ->where('vigente', true)
            ->exists();
    }

    public function obtenerCertificadoAdminVigente(): ?Certificado
    {
        return Certificado::query()
            ->where('tipo', Certificado::TIPO_ADMIN)
            ->where('vigente', true)
            ->latest('id')
            ->first();
    }

    public function guardarCertificado(array $datos): Certificado
    {
        return Certificado::create($datos);
    }

    public function marcarCertificadoNoVigente(Certificado $certificado): void
    {
        $certificado->forceFill(['vigente' => false])->save();
    }
}
