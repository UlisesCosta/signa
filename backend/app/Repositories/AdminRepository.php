<?php

namespace App\Repositories;

use App\Models\Administrador;
use App\Models\Certificado;
use BadMethodCallException;

/**
 * Capa de datos del administrador (autoridad certificadora).
 *
 * Los métodos están vacíos a propósito: la implementación real es de Ulises
 * (T3.1). Mientras tanto, lanzan BadMethodCallException.
 */
class AdminRepository
{
    public function obtenerAdministrador(): ?Administrador
    {
        throw new BadMethodCallException('AdminRepository::obtenerAdministrador() lo implementa Ulises en T3.1.');
    }

    public function crearAdministrador(array $datos): Administrador
    {
        throw new BadMethodCallException('AdminRepository::crearAdministrador() lo implementa Ulises en T3.1.');
    }

    public function existeCertificadoAdmin(): bool
    {
        throw new BadMethodCallException('AdminRepository::existeCertificadoAdmin() lo implementa Ulises en T3.2.');
    }

    public function obtenerCertificadoAdminVigente(): ?Certificado
    {
        throw new BadMethodCallException('AdminRepository::obtenerCertificadoAdminVigente() lo implementa Ulises en T3.1.');
    }

    public function guardarCertificado(array $datos): Certificado
    {
        throw new BadMethodCallException('AdminRepository::guardarCertificado() lo implementa Ulises en T3.3.');
    }

    public function marcarCertificadoNoVigente(Certificado $certificado): void
    {
        throw new BadMethodCallException('AdminRepository::marcarCertificadoNoVigente() lo implementa Ulises en T3.4.');
    }
}
