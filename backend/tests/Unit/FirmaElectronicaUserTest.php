<?php

namespace Tests\Unit;

use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\CertificadosDePrueba;

class FirmaElectronicaUserTest extends TestCase
{
    use CertificadosDePrueba;

    public function test_el_certificado_del_usuario_lo_firma_el_admin(): void
    {
        $admin = $this->crearAdmin();
        $usuario = $this->crearUsuario($admin);

        $infoAdmin = openssl_x509_parse($admin->getCertificado());
        $infoUsuario = openssl_x509_parse($usuario->getCertificado());

        $this->assertIsArray($infoAdmin);
        $this->assertIsArray($infoUsuario);
        $this->assertSame($infoAdmin['subject'], $infoUsuario['issuer']);
        $this->assertSame('Juan Pérez', $infoUsuario['subject']['CN']);
        $this->assertSame('Ing. Industrial', $infoUsuario['subject']['OU']);
        $this->assertSame('juan@tuxtla.tecnm.mx', $infoUsuario['subject']['emailAddress']);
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
