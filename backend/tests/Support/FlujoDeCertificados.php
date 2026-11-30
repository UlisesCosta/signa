<?php

namespace Tests\Support;

use App\Models\Certificado;
use App\Models\Usuario;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudCertificadoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CertificadoAdminService;
use App\Services\CertificadoUsuarioService;
use App\Services\SolicitudCertificadoService;

/**
 * Flujo completo de certificados por folio, para las pruebas de solicitudes.
 *
 * Genera el certificado del administrador y emite el de un usuario pasando por
 * los mismos servicios que usa la API (solicitar → firmar → descargar), de modo
 * que la evidencia de la prueba sea la de la base de datos real.
 */
trait FlujoDeCertificados
{
    /**
     * @return array{archivos: array{llave_privada: string, llave_publica: string, certificado: string}, llave_privada: string, certificado: Certificado}
     */
    protected function generarCertificadoAdmin(string $nombre = 'María Gómez'): array
    {
        $archivos = app(CertificadoAdminService::class)->generar([
            'nombre' => $nombre,
            'organizacion' => 'Ing. en Sistemas Computacionales',
            'correo' => 'admin@tuxtla.tecnm.mx',
        ]);

        $certificado = app(AdminRepository::class)->obtenerCertificadoAdminVigente();
        $this->assertNotNull($certificado);

        return [
            'archivos' => $archivos,
            'llave_privada' => (string) base64_decode($archivos['llave_privada'], true),
            'certificado' => $certificado,
        ];
    }

    /**
     * Emite el certificado de un usuario con el administrador indicado.
     *
     * @param  array{llave_privada: string}  $admin
     * @param  array{nombre?: string, organizacion?: string, correo?: string}  $datos
     * @return array{datos: array{nombre: string, organizacion: string, correo: string}, llave_privada: string, llave_publica: string, certificado_pem: string, certificado: Certificado, usuario: Usuario}
     */
    protected function emitirCertificadoUsuario(array $admin, array $datos = []): array
    {
        $datos = $datos + [
            'nombre' => 'Juan Pérez',
            'organizacion' => 'Ing. Industrial',
            'correo' => 'juan@tuxtla.tecnm.mx',
        ];

        $solicitud = app(CertificadoUsuarioService::class)->solicitar($datos);
        $registro = app(SolicitudCertificadoRepository::class)->buscarPorFolio($solicitud['folio']);
        $this->assertNotNull($registro);

        app(SolicitudCertificadoService::class)->firmar($registro->id, $admin['llave_privada']);

        $descarga = app(CertificadoUsuarioService::class)->descargar(
            $solicitud['folio'],
            $datos['nombre'],
            $datos['correo'],
        );

        $usuario = app(UsuarioRepository::class)->buscarPorCorreo($datos['correo']);
        $this->assertNotNull($usuario);

        $certificado = app(UsuarioRepository::class)->obtenerCertificadoUsuarioVigente($usuario->id);
        $this->assertNotNull($certificado);

        return [
            'datos' => $datos,
            'llave_privada' => (string) base64_decode($solicitud['archivos']['llave_privada'], true),
            'llave_publica' => (string) base64_decode($solicitud['archivos']['llave_publica'], true),
            'certificado_pem' => (string) base64_decode($descarga['certificado'], true),
            'certificado' => $certificado,
            'usuario' => $usuario,
        ];
    }
}
