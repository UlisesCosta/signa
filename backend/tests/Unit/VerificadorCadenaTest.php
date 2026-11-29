<?php

namespace Tests\Unit;

use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Firma\VerificadorCadena;
use PHPUnit\Framework\TestCase;
use Tests\Support\CertificadosDePrueba;

class VerificadorCadenaTest extends TestCase
{
    use CertificadosDePrueba;

    private const DATOS = '{"puesto":"Desarrollador backend","experiencia":"3 años"}';

    private FirmaElectronicaAdmin $admin;

    private FirmaElectronicaUser $usuario;

    private VerificadorCadena $verificador;

    private string $firma;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->crearAdmin();
        $this->usuario = $this->crearUsuario($this->admin);
        $this->verificador = new VerificadorCadena;
        $this->firma = $this->usuario->firmar(self::DATOS);
    }

    public function test_verificar_firma_acepta_la_firma_contra_el_certificado_adjunto(): void
    {
        $this->assertTrue(
            $this->verificador->verificarFirma(self::DATOS, $this->firma, $this->usuario->getCertificado()),
        );
    }

    public function test_verificar_firma_rechaza_otro_certificado_y_un_pem_ilegible(): void
    {
        $otroUsuario = $this->crearUsuario($this->admin, 'Ana', 'Contabilidad', 'ana@tuxtla.tecnm.mx');

        $this->assertFalse(
            $this->verificador->verificarFirma(self::DATOS, $this->firma, $otroUsuario->getCertificado()),
        );
        $this->assertFalse(
            $this->verificador->verificarFirma(self::DATOS, $this->firma, 'basura'),
        );
    }

    public function test_verificar_cadena_acepta_un_certificado_emitido_por_el_admin_vigente(): void
    {
        $this->assertTrue(
            $this->verificador->verificarCadena($this->usuario->getCertificado(), $this->admin->getCertificado()),
        );
        $this->assertSame(
            ['raiz_valida' => true, 'firmado_por_admin' => true, 'vigente' => true],
            $this->verificador->inspeccionarCadena($this->usuario->getCertificado(), $this->admin->getCertificado()),
        );
    }

    public function test_un_certificado_de_otra_autoridad_no_pasa_como_emitido_por_el_admin(): void
    {
        $otraAutoridad = $this->crearAdmin('Otro Admin', 'Sistemas', 'otro@tuxtla.tecnm.mx');
        $certificadoAjeno = $this->crearUsuario($otraAutoridad)->getCertificado();

        $chequeos = $this->verificador->inspeccionarCadena($certificadoAjeno, $this->admin->getCertificado());

        $this->assertTrue($chequeos['raiz_valida']);
        $this->assertFalse($chequeos['firmado_por_admin']);
        $this->assertFalse(
            $this->verificador->verificarCadena($certificadoAjeno, $this->admin->getCertificado()),
        );
    }

    public function test_un_certificado_autofirmado_de_usuario_no_pasa_como_emitido_por_el_admin(): void
    {
        $config = dirname(__DIR__, 2).'/app/Firma/openssl.cnf';
        $usuarioAutofirmado = new FirmaElectronicaUser('Ana', 'Contabilidad', 'ana@tuxtla.tecnm.mx');
        $usuarioAutofirmado->generarLlaves();

        $llave = openssl_pkey_get_private($usuarioAutofirmado->getLlavePrivada());
        $csr = openssl_csr_new(['commonName' => 'Ana'], $llave, [
            'config' => $config,
            'digest_alg' => 'sha512',
        ]);
        $x509 = openssl_csr_sign($csr, null, $llave, 1, [
            'config' => $config,
            'digest_alg' => 'sha512',
            'x509_extensions' => 'v3_usuario',
        ]);
        openssl_x509_export($x509, $autofirmado);

        $this->assertFalse(
            $this->verificador->verificarCadena($autofirmado, $this->admin->getCertificado()),
        );
    }

    public function test_un_pem_ilegible_no_lanza_y_no_es_una_cadena_valida(): void
    {
        $this->assertFalse($this->verificador->verificarCadena('basura', $this->admin->getCertificado()));
        $this->assertFalse($this->verificador->verificarCadena($this->usuario->getCertificado(), 'basura'));
    }

    public function test_un_certificado_fuera_de_vigencia_es_rechazado(): void
    {
        $config = dirname(__DIR__, 2).'/app/Firma/openssl.cnf';
        $llave = openssl_pkey_new(['config' => $config, 'private_key_bits' => 2048]);
        $csr = openssl_csr_new(['commonName' => 'Caducado'], $llave, [
            'config' => $config,
            'digest_alg' => 'sha512',
        ]);

        // PHP 8.5 rechaza días negativos: con 0 días el certificado nace con
        // notAfter == notBefore y, tras un segundo, ya está vencido.
        $x509 = openssl_csr_sign($csr, $this->admin->getCertificado(), $this->admin->getLlavePrivada(), 0, [
            'config' => $config,
            'digest_alg' => 'sha512',
            'x509_extensions' => 'v3_usuario',
        ]);
        openssl_x509_export($x509, $certificadoVencido);
        sleep(1);

        $chequeos = $this->verificador->inspeccionarCadena($certificadoVencido, $this->admin->getCertificado());

        $this->assertTrue($chequeos['firmado_por_admin']);
        $this->assertFalse($chequeos['vigente']);
        $this->assertFalse(
            $this->verificador->verificarCadena($certificadoVencido, $this->admin->getCertificado()),
        );
    }

    public function test_rotar_el_admin_invalida_la_cadena_pero_no_la_firma(): void
    {
        $adminNuevo = $this->crearAdmin('Admin Nuevo', 'Sistemas', 'nuevo@tuxtla.tecnm.mx');

        $this->assertTrue(
            $this->verificador->verificarFirma(self::DATOS, $this->firma, $this->usuario->getCertificado()),
        );
        $this->assertFalse(
            $this->verificador->verificarCadena($this->usuario->getCertificado(), $adminNuevo->getCertificado()),
        );
        $this->assertSame(
            ['raiz_valida' => true, 'firmado_por_admin' => false, 'vigente' => true],
            $this->verificador->inspeccionarCadena(
                $this->usuario->getCertificado(),
                $adminNuevo->getCertificado(),
            ),
        );
    }
}
