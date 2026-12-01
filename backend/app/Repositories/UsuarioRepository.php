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

    /**
     * Busca el certificado de usuario por su huella SHA-512.
     *
     * La huella se calcula sobre el certificado, así que identifica el archivo
     * que sube el usuario aunque el PEM venga con espacios distintos.
     */
    public function buscarCertificadoUsuarioPorHuella(string $huella): ?Certificado
    {
        return Certificado::query()
            ->where('tipo', Certificado::TIPO_USUARIO)
            ->where('huella', $huella)
            ->first();
    }

    /**
     * Invalida todos los certificados de usuario vigentes.
     *
     * Se usa al rotar la llave del administrador: toda la cadena de confianza
     * depende de esa llave, así que ningún certificado emitido con la anterior
     * puede seguir considerándose válido.
     *
     * @return int Cantidad de certificados marcados.
     */
    public function marcarCertificadosUsuarioNoVigentes(): int
    {
        return Certificado::query()
            ->where('tipo', Certificado::TIPO_USUARIO)
            ->where('vigente', true)
            ->update(['vigente' => false]);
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

    /**
     * Busca el certificado de usuario vigente cuya huella SHA-512 coincide.
     *
     * Se usa al registrar una solicitud de empleo: el certificado adjunto ya fue
     * emitido por el administrador (flujo por folio) y se identifica por su huella.
     */
    public function buscarCertificadoPorHuella(string $huella): ?Certificado
    {
        return Certificado::query()
            ->where('tipo', Certificado::TIPO_USUARIO)
            ->where('huella', $huella)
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
