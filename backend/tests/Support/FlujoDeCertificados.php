<?php

namespace Tests\Support;

use App\Models\Certificado;
use App\Models\SolicitudCertificado;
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
 * Pasa por los mismos servicios que usa la API (solicitar → firmar → descargar),
 * de modo que la evidencia de la prueba sea la de la base de datos real.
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
     * Solicita y firma el certificado de un usuario, SIN descargarlo.
     *
     * Deja el folio listo para descargar, que es el punto donde se puede probar
     * qué pasa si el administrador rota su llave en el medio.
     *
     * @param  array{llave_privada: string}  $admin
     * @param  array{nombre?: string, organizacion?: string, correo?: string}  $datos
     * @return array{datos: array{nombre: string, organizacion: string, correo: string}, folio: string, solicitud: SolicitudCertificado, llave_privada: string, llave_publica: string}
     */
    protected function solicitarYFirmarCertificadoUsuario(array $admin, array $datos = []): array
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

        return [
            'datos' => $datos,
            'folio' => $solicitud['folio'],
            'solicitud' => $registro->refresh(),
            'llave_privada' => (string) base64_decode($solicitud['archivos']['llave_privada'], true),
            'llave_publica' => (string) base64_decode($solicitud['archivos']['llave_publica'], true),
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
        $base = $this->solicitarYFirmarCertificadoUsuario($admin, $datos);

        $descarga = app(CertificadoUsuarioService::class)->descargar(
            $base['folio'],
            $base['datos']['nombre'],
            $base['datos']['correo'],
        );

        $usuario = app(UsuarioRepository::class)->buscarPorCorreo($base['datos']['correo']);
        $this->assertNotNull($usuario);

        $certificado = app(UsuarioRepository::class)->obtenerCertificadoUsuarioVigente($usuario->id);
        $this->assertNotNull($certificado);

        return [
            'datos' => $base['datos'],
            'llave_privada' => $base['llave_privada'],
            'llave_publica' => $base['llave_publica'],
            'certificado_pem' => (string) base64_decode($descarga['certificado'], true),
            'certificado' => $certificado,
            'usuario' => $usuario,
        ];
    }
}
