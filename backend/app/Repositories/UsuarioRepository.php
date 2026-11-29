<?php

namespace App\Repositories;

use App\Models\Certificado;
use App\Models\Usuario;

/**
 * Capa de datos del usuario.
 *
 * Un usuario se identifica por su correo: si vuelve a pedir un certificado, se
 * reutiliza su fila y se conserva el historial de certificados. Solo se guarda
 * información pública; la llave privada nunca toca la base de datos.
 */
class UsuarioRepository
{
    public function crearUsuario(array $datos): Usuario
    {
        return Usuario::create($datos);
    }

    public function buscarPorCorreo(string $correo): ?Usuario
    {
        return Usuario::query()->where('correo', $correo)->first();
    }

    public function obtenerCertificadoUsuarioVigente(int $usuarioId): ?Certificado
    {
        return Certificado::query()
            ->where('tipo', Certificado::TIPO_USUARIO)
            ->where('usuario_id', $usuarioId)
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
