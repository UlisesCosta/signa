<?php

namespace Tests\Unit;

use App\Firma\FirmaElectronica;
use App\Firma\FirmaElectronicaUser;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\CertificadosDePrueba;
use Tests\Support\ParseoCertificados;

class FirmaElectronicaCsrTest extends TestCase
{
    use CertificadosDePrueba;
    use ParseoCertificados;

    private const DATOS = '{"puesto":"Desarrollador backend"}';

    private function usuarioConLlaves(): FirmaElectronicaUser
    {
        $usuario = new FirmaElectronicaUser('Ana Torres', 'Recursos Humanos', 'ana@tuxtla.tecnm.mx');
        $usuario->generarLlaves();

        return $usuario;
    }

    public function test_crear_csr_exporta_un_pem_con_los_datos_y_la_llave_publica_del_titular(): void
    {
        $usuario = $this->usuarioConLlaves();
        $csr = $usuario->crearCsr();

        $this->assertStringContainsString('CERTIFICATE REQUEST', $csr);
        $this->assertStringNotContainsString('PRIVATE', $csr);

        $subject = $this->subjectDeCsr($csr);
        $this->assertSame('MX', $subject['C']);
        $this->assertSame('Chiapas', $subject['ST']);
        $this->assertSame('Tuxtla Gutiérrez', $subject['L']);
        $this->assertSame('Instituto Tecnológico de Tuxtla Gutiérrez', $subject['O']);
        $this->assertSame('Recursos Humanos', $subject['OU']);
        $this->assertSame('Ana Torres', $subject['CN']);
        $this->assertSame('ana@tuxtla.tecnm.mx', $subject['emailAddress']);

        $llave = openssl_csr_get_public_key($csr);
        $this->assertNotFalse($llave);
        $detalles = openssl_pkey_get_details($llave);
        $this->assertIsArray($detalles);
        $this->assertSame($usuario->getLlavePublica(), $detalles['key']);
    }

    public function test_crear_csr_sin_llave_privada_lanza_logic_exception(): void
    {
        $usuario = new FirmaElectronicaUser('Ana', 'Recursos Humanos', 'ana@tuxtla.tecnm.mx');

        $this->expectException(LogicException::class);

        $usuario->crearCsr();
    }

    public function test_el_admin_firma_el_csr_y_el_certificado_valida_contra_su_certificado(): void
    {
        $admin = $this->crearAdmin();
        $usuario = $this->usuarioConLlaves();
        $csr = $usuario->crearCsr();

        $certificado = $admin->firmarCsrUsuario($csr);

        $this->assertSame(1, openssl_x509_verify($certificado, $admin->getCertificado()));

        $parse = $this->parsearCertificado($certificado);
        $subject = $parse['subject'];
        $info = $parse['info'];

        $this->assertSame('Ana Torres', $subject['CN']);
        $this->assertSame('Recursos Humanos', $subject['OU']);
        $this->assertSame('ana@tuxtla.tecnm.mx', $subject['emailAddress']);
        $this->assertSame('María Gómez', $parse['issuer']['CN']);
        $this->assertStringContainsString('CA:FALSE', $info['extensions']['basicConstraints']);
        $this->assertStringContainsString('sha512', strtolower($info['signatureTypeSN']));

        $dias = ($info['validTo_time_t'] - $info['validFrom_time_t']) / 86400;
        $this->assertEqualsWithDelta(1825, $dias, 0.01);

        $llave = openssl_pkey_get_public($certificado);
        $this->assertNotFalse($llave);
        $detalles = openssl_pkey_get_details($llave);
        $this->assertSame($usuario->getLlavePublica(), $detalles['key']);
        $this->assertSame($usuario->getLlavePublica(), FirmaElectronica::extraerLlavePublicaDeCsr($csr));
    }

    public function test_el_certificado_firmado_permite_firmar_y_verificar_con_la_llave_del_usuario(): void
    {
        $admin = $this->crearAdmin();
        $usuario = $this->usuarioConLlaves();
        $certificado = $admin->firmarCsrUsuario($usuario->crearCsr());
        $usuario->setCertificado($certificado);

        $firma = $usuario->firmar(self::DATOS);

        $this->assertTrue($usuario->verificar(self::DATOS, $firma));
        $this->assertFalse($usuario->verificar(self::DATOS.' ', $firma));

        $soloPublica = new FirmaElectronicaUser;
        $soloPublica->setCertificado($certificado);
        $this->assertTrue($soloPublica->verificar(self::DATOS, $firma));
    }

    public function test_un_certificado_firmado_por_un_admin_no_valida_contra_otro_admin(): void
    {
        $admin = $this->crearAdmin();
        $otroAdmin = $this->crearAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');
        $usuario = $this->usuarioConLlaves();

        $certificado = $admin->firmarCsrUsuario($usuario->crearCsr());

        $this->assertSame(1, openssl_x509_verify($certificado, $admin->getCertificado()));
        $this->assertSame(0, openssl_x509_verify($certificado, $otroAdmin->getCertificado()));
    }

    public function test_la_huella_del_certificado_firmado_es_sha512(): void
    {
        $admin = $this->crearAdmin();
        $certificado = $admin->firmarCsrUsuario($this->usuarioConLlaves()->crearCsr());

        $huella = FirmaElectronica::huellaDe($certificado);

        $this->assertSame(128, strlen($huella));
        $this->assertTrue(ctype_xdigit($huella));
        $this->assertSame(openssl_x509_fingerprint($certificado, 'sha512'), $huella);
    }

    public function test_firmar_un_csr_ilegible_lanza_runtime_exception(): void
    {
        $admin = $this->crearAdmin();

        $this->expectException(RuntimeException::class);

        @$admin->firmarCsrUsuario('basura');
    }

    public function test_extraer_la_llave_publica_de_un_csr_ilegible_lanza_runtime_exception(): void
    {
        $this->expectException(RuntimeException::class);

        FirmaElectronica::extraerLlavePublicaDeCsr('basura');
    }
}
