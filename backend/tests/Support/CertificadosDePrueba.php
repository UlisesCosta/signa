<?php

namespace Tests\Support;

use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Models\Certificado;

/**
 * Utilidades compartidas por las pruebas de certificados.
 *
 * Todo el material criptográfico se genera en memoria; ninguna prueba escribe
 * llaves privadas a disco.
 */
trait CertificadosDePrueba
{
    protected function crearAdmin(
        string $nombre = 'María Gómez',
        string $organizacion = 'Ing. en Sistemas Computacionales',
        string $correo = 'admin@tuxtla.tecnm.mx',
    ): FirmaElectronicaAdmin {
        $admin = new FirmaElectronicaAdmin($nombre, $organizacion, $correo);
        $admin->generarLlaves();
        $admin->generarCertificado();

        return $admin;
    }

    protected function crearUsuario(
        FirmaElectronicaAdmin $admin,
        string $nombre = 'Juan Pérez',
        string $organizacion = 'Ing. Industrial',
        string $correo = 'juan@tuxtla.tecnm.mx',
    ): FirmaElectronicaUser {
        $usuario = new FirmaElectronicaUser($nombre, $organizacion, $correo);
        $usuario->generarLlaves();
        $usuario->generarCertificado($admin);

        return $usuario;
    }

    protected function certificadoAdminDe(FirmaElectronicaAdmin $admin, int $id = 1): Certificado
    {
        $certificado = new Certificado([
            'tipo' => Certificado::TIPO_ADMIN,
            'emisor_id' => $id,
            'certificado_pem' => $admin->getCertificado(),
            'llave_publica_pem' => $admin->getLlavePublica(),
            'huella' => $admin->calcularHuella(),
            'vigente' => true,
        ]);
        $certificado->id = $id;

        return $certificado;
    }
}
