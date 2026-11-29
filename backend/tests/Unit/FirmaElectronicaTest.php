<?php

namespace Tests\Unit;

use App\Firma\FirmaElectronicaUser;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Tests\Support\CertificadosDePrueba;

class FirmaElectronicaTest extends TestCase
{
    use CertificadosDePrueba;

    private const DATOS = '{"puesto":"Desarrollador backend","experiencia":"3 años"}';

    public function test_firmar_devuelve_hexadecimal_sha512(): void
    {
        $usuario = $this->crearUsuario($this->crearAdmin());

        $firma = $usuario->firmar(self::DATOS);

        $this->assertSame(512, strlen($firma));
        $this->assertTrue(ctype_xdigit($firma));
    }

    public function test_verificar_acepta_la_firma_original(): void
    {
        $usuario = $this->crearUsuario($this->crearAdmin());
        $firma = $usuario->firmar(self::DATOS);

        $this->assertTrue($usuario->verificar(self::DATOS, $firma));
    }

    public function test_datos_alterados_invalidan_la_firma(): void
    {
        $usuario = $this->crearUsuario($this->crearAdmin());
        $firma = $usuario->firmar(self::DATOS);

        $this->assertFalse($usuario->verificar(self::DATOS.' ', $firma));
    }

    public function test_un_bit_alterado_en_la_firma_la_invalida(): void
    {
        $usuario = $this->crearUsuario($this->crearAdmin());
        $firma = $usuario->firmar(self::DATOS);
        $alterada = ($firma[0] === 'a' ? 'b' : 'a').substr($firma, 1);

        $this->assertFalse($usuario->verificar(self::DATOS, $alterada));
    }

    public function test_una_firma_mal_formada_o_vacia_devuelve_false(): void
    {
        $usuario = $this->crearUsuario($this->crearAdmin());

        $this->assertFalse($usuario->verificar(self::DATOS, 'no-es-hexadecimal'));
        $this->assertFalse($usuario->verificar(self::DATOS, ''));
    }

    public function test_sin_llave_privada_firmar_lanza_logic_exception(): void
    {
        $usuario = new FirmaElectronicaUser;

        $this->expectException(LogicException::class);

        $usuario->firmar('x');
    }

    public function test_una_llave_privada_ilegible_lanza_invalid_argument_exception(): void
    {
        $usuario = new FirmaElectronicaUser;
        $usuario->setLlavePrivada('basura');

        $this->expectException(InvalidArgumentException::class);

        $usuario->firmar('x');
    }

    public function test_verificar_sin_certificado_ni_llave_publica_lanza_logic_exception(): void
    {
        $usuario = new FirmaElectronicaUser;

        $this->expectException(LogicException::class);

        $usuario->verificar(self::DATOS, str_repeat('a', 512));
    }

    public function test_descartar_la_llave_privada_no_impide_verificar(): void
    {
        $usuario = $this->crearUsuario($this->crearAdmin());
        $firma = $usuario->firmar(self::DATOS);

        $usuario->setLlavePrivada(null);

        $this->assertNull($usuario->getLlavePrivada());
        $this->assertTrue($usuario->verificar(self::DATOS, $firma));
    }
}
