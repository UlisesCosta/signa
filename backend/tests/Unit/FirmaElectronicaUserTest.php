<?php

namespace Tests\Unit;

use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\CertificadosDePrueba;
use Tests\Support\ParseoCertificados;

class FirmaElectronicaUserTest extends TestCase
{
    use CertificadosDePrueba;
    use ParseoCertificados;

    public function test_el_certificado_del_usuario_lo_firma_el_admin(): void
    {
        $admin = $this->crearAdmin();
        $usuario = $this->crearUsuario($admin);

        $parseAdmin = $this->parsearCertificado($admin->getCertificado());
        $parseUsuario = $this->parsearCertificado($usuario->getCertificado());
        $subjectUsuario = $parseUsuario['subject'];
        $infoUsuario = $parseUsuario['info'];

        $this->assertSame($parseAdmin['subject'], $parseUsuario['issuer']);
        $this->assertSame('Juan Pérez', $subjectUsuario['CN']);
        $this->assertSame('Ing. Industrial', $subjectUsuario['OU']);
        $this->assertSame('juan@tuxtla.tecnm.mx', $subjectUsuario['emailAddress']);
        $this->assertStringContainsString('CA:FALSE', $infoUsuario['extensions']['basicConstraints']);

        $dias = ($infoUsuario['validTo_time_t'] - $infoUsuario['validFrom_time_t']) / 86400;
        $this->assertEqualsWithDelta(1825, $dias, 0.01);
        $this->assertSame(1, openssl_x509_verify($usuario->getCertificado(), $admin->getCertificado()));
        $this->assertStringNotContainsString('PRIVATE', $usuario->getCertificado());
    }

    public function test_sin_emisor_lanza_invalid_argument_exception(): void
    {
        $usuario = new FirmaElectronicaUser('Ana', 'Contabilidad', 'ana@tuxtla.tecnm.mx');
        $usuario->generarLlaves();

        $this->expectException(InvalidArgumentException::class);

        $usuario->generarCertificado();
    }

    public function test_un_emisor_con_llave_ajena_no_emite_certificado(): void
    {
        $admin = $this->crearAdmin();
        $otroAdmin = $this->crearAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');

        $impostor = new FirmaElectronicaAdmin;
        $impostor->setCertificado($admin->getCertificado());
        $impostor->setLlavePrivada($otroAdmin->getLlavePrivada());

        $usuario = new FirmaElectronicaUser('Ana', 'Contabilidad', 'ana@tuxtla.tecnm.mx');
        $usuario->generarLlaves();

        try {
            $usuario->generarCertificado($impostor);
            $this->fail('Se esperaba InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->assertNull($usuario->getCertificado());
        }
    }
}
