<?php

namespace Tests\Unit;

use App\Firma\FirmaElectronicaAdmin;
use PHPUnit\Framework\TestCase;
use Tests\Support\CertificadosDePrueba;
use Tests\Support\ParseoCertificados;

class FirmaElectronicaAdminTest extends TestCase
{
    use CertificadosDePrueba;
    use ParseoCertificados;

    public function test_generar_llaves_crea_un_par_rsa_de_2048_bits_en_pem(): void
    {
        $admin = new FirmaElectronicaAdmin;
        $admin->generarLlaves();

        $llave = openssl_pkey_get_private($admin->getLlavePrivada());
        $this->assertNotFalse($llave);

        $detalles = openssl_pkey_get_details($llave);
        $this->assertIsArray($detalles);
        $this->assertSame(OPENSSL_KEYTYPE_RSA, $detalles['type']);
        $this->assertSame(2048, $detalles['bits']);

        $this->assertStringContainsString('PRIVATE KEY', $admin->getLlavePrivada());
        $this->assertStringContainsString('PUBLIC KEY', $admin->getLlavePublica());
        $this->assertStringNotContainsString('PRIVATE', $admin->getLlavePublica());
    }

    public function test_el_certificado_es_autofirmado_con_el_dn_y_la_vigencia_esperados(): void
    {
        $admin = $this->crearAdmin();
        $parse = $this->parsearCertificado($admin->getCertificado());
        $subject = $parse['subject'];
        $info = $parse['info'];

        $this->assertSame($subject, $parse['issuer']);
        $this->assertSame('MX', $subject['C']);
        $this->assertSame('Chiapas', $subject['ST']);
        $this->assertSame('Tuxtla Gutiérrez', $subject['L']);
        $this->assertSame('Instituto Tecnológico de Tuxtla Gutiérrez', $subject['O']);
        $this->assertSame('Ing. en Sistemas Computacionales', $subject['OU']);
        $this->assertSame('María Gómez', $subject['CN']);
        $this->assertSame('admin@tuxtla.tecnm.mx', $subject['emailAddress']);

        $dias = ($info['validTo_time_t'] - $info['validFrom_time_t']) / 86400;
        $this->assertEqualsWithDelta(1825, $dias, 0.01);
        $this->assertStringContainsString('sha512', strtolower($info['signatureTypeSN']));
        $this->assertStringContainsString('CA:TRUE', $info['extensions']['basicConstraints']);
        $this->assertStringNotContainsString('PRIVATE', $admin->getCertificado());
    }

    public function test_la_huella_es_sha512_y_la_llave_coincide_con_el_certificado(): void
    {
        $admin = $this->crearAdmin();

        $huella = $admin->calcularHuella();
        $this->assertSame(128, strlen($huella));
        $this->assertTrue(ctype_xdigit($huella));
        $this->assertTrue($admin->llaveCoincideConCertificado());
    }

    public function test_generar_llaves_de_nuevo_descarta_el_certificado_anterior(): void
    {
        $admin = $this->crearAdmin();
        $this->assertNotNull($admin->getCertificado());

        $admin->generarLlaves();

        $this->assertNull($admin->getCertificado());
    }
}
