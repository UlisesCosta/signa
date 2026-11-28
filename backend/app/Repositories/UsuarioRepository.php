<?php

namespace App\Repositories;

use App\Models\Certificado;
use App\Models\Usuario;
use BadMethodCallException;

/**
 * Capa de datos del usuario.
 *
 * Los métodos están vacíos a propósito: la implementación real es de Ulises
 * (T3.1). Mientras tanto, lanzan BadMethodCallException.
 */
class UsuarioRepository
{
    public function crearUsuario(array $datos): Usuario
    {
        throw new BadMethodCallException('UsuarioRepository::crearUsuario() lo implementa Ulises en T3.1.');
    }

    public function obtenerCertificadoUsuarioVigente(int $usuarioId): ?Certificado
    {
        throw new BadMethodCallException('UsuarioRepository::obtenerCertificadoUsuarioVigente() lo implementa Ulises en T3.1.');
    }

    public function guardarCertificado(array $datos): Certificado
    {
        throw new BadMethodCallException('UsuarioRepository::guardarCertificado() lo implementa Ulises en T3.1.');
    }

    public function marcarCertificadoNoVigente(Certificado $certificado): void
    {
        throw new BadMethodCallException('UsuarioRepository::marcarCertificadoNoVigente() lo implementa Ulises en T3.1.');
    }
}
