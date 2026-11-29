<?php

/**
 * T1.6 — Prueba del núcleo criptográfico, sin BD ni API ni Laravel.
 *
 * Uso (desde la raíz del repo):  php backend/scripts/probar-nucleo.php
 * Sale con código 0 si todo pasa y 1 si algo falla.
 */

use App\Firma\FirmaElectronicaAdmin;
use App\Firma\FirmaElectronicaUser;
use App\Firma\VerificadorCadena;

spl_autoload_register(function (string $clase): void {
    $prefijo = 'App\\Firma\\';
    if (str_starts_with($clase, $prefijo)) {
        require __DIR__ . '/../app/Firma/' . substr($clase, strlen($prefijo)) . '.php';
    }
});

$pasaron = 0;
$fallaron = 0;

function comprobar(string $descripcion, bool $condicion): void
{
    global $pasaron, $fallaron;
    if ($condicion) {
        $pasaron++;
        echo "  [ok]    $descripcion\n";
    } else {
        $fallaron++;
        echo "  [FALLA] $descripcion\n";
    }
}

function lanza(callable $accion, string $clase): bool
{
    try {
        $accion();
    } catch (Throwable $e) {
        return $e instanceof $clase;
    }

    return false;
}

function nuevoAdmin(): FirmaElectronicaAdmin
{
    $admin = new FirmaElectronicaAdmin('María Gómez', 'Ing. en Sistemas Computacionales', 'admin@tuxtla.tecnm.mx');
    $admin->generarLlaves();
    $admin->generarCertificado();

    return $admin;
}

function nuevoUsuario(FirmaElectronicaAdmin $admin): FirmaElectronicaUser
{
    $usuario = new FirmaElectronicaUser('Juan Pérez', 'Ing. Industrial', 'juan@tuxtla.tecnm.mx');
    $usuario->generarLlaves();
    $usuario->generarCertificado($admin);

    return $usuario;
}

$verificador = new VerificadorCadena();

echo "\n1. Llaves (T1.1)\n";
$admin = new FirmaElectronicaAdmin('María Gómez', 'Ing. en Sistemas Computacionales', 'admin@tuxtla.tecnm.mx');
$admin->generarLlaves();
$detalles = openssl_pkey_get_details(openssl_pkey_get_private($admin->getLlavePrivada()));
comprobar('la llave es RSA de 2048 bits', $detalles['type'] === OPENSSL_KEYTYPE_RSA && $detalles['bits'] === 2048);
comprobar('la llave privada y la pública están en PEM', str_contains($admin->getLlavePrivada(), 'PRIVATE KEY') && str_contains($admin->getLlavePublica(), 'PUBLIC KEY'));
comprobar('la llave pública no contiene material privado', !str_contains($admin->getLlavePublica(), 'PRIVATE'));

echo "\n2. Certificado del administrador (T1.2)\n";
$admin->generarCertificado();
$certAdmin = $admin->getCertificado();
$info = openssl_x509_parse($certAdmin);
comprobar('es autofirmado (emisor == titular)', $info['issuer'] === $info['subject']);
comprobar('DN: C, ST, L, O fijos', $info['subject']['C'] === 'MX' && $info['subject']['ST'] === 'Chiapas' && $info['subject']['L'] === 'Tuxtla Gutiérrez' && $info['subject']['O'] === 'Instituto Tecnológico de Tuxtla Gutiérrez');
comprobar('DN: OU, CN y correo vienen del formulario', $info['subject']['OU'] === 'Ing. en Sistemas Computacionales' && $info['subject']['CN'] === 'María Gómez' && $info['subject']['emailAddress'] === 'admin@tuxtla.tecnm.mx');
$dias = ($info['validTo_time_t'] - $info['validFrom_time_t']) / 86400;
comprobar('vigencia de 1825 días', abs($dias - 1825) < 1);
comprobar('firmado con SHA-512', str_contains(strtolower($info['signatureTypeSN']), 'sha512'));
comprobar('marcado como CA', str_contains($info['extensions']['basicConstraints'] ?? '', 'CA:TRUE'));
comprobar('el certificado no contiene la llave privada', !str_contains($certAdmin, 'PRIVATE'));
$huella = $admin->calcularHuella();
comprobar('huella SHA-512 de 128 caracteres hexadecimales', strlen($huella) === 128 && ctype_xdigit($huella));
comprobar('la llave privada coincide con el certificado', $admin->llaveCoincideConCertificado());

echo "\n3. Certificado de usuario firmado por el admin (T1.3)\n";
$usuario = nuevoUsuario($admin);
$certUsuario = $usuario->getCertificado();
$infoU = openssl_x509_parse($certUsuario);
comprobar('el emisor es el titular del certificado del admin', $infoU['issuer'] === $info['subject']);
comprobar('el titular es el usuario (CN y OU)', $infoU['subject']['CN'] === 'Juan Pérez' && $infoU['subject']['OU'] === 'Ing. Industrial');
comprobar('NO es CA (no puede emitir otros certificados)', str_contains($infoU['extensions']['basicConstraints'] ?? '', 'CA:FALSE'));
comprobar('vigencia de 1825 días', abs((($infoU['validTo_time_t'] - $infoU['validFrom_time_t']) / 86400) - 1825) < 1);
comprobar('verifica contra el certificado del admin', openssl_x509_verify($certUsuario, $certAdmin) === 1);
comprobar('sin emisor lanza InvalidArgumentException', lanza(fn () => (new FirmaElectronicaUser('x', 'y', 'z@z.mx'))->generarCertificado(), InvalidArgumentException::class));
$otroAdmin = nuevoAdmin();
$impostor = new FirmaElectronicaAdmin();
$impostor->setCertificado($admin->getCertificado());
$impostor->setLlavePrivada($otroAdmin->getLlavePrivada());
$sinCoincidir = new FirmaElectronicaUser('Ana', 'Contabilidad', 'ana@tuxtla.tecnm.mx');
$sinCoincidir->generarLlaves();
comprobar('llave de admin que no corresponde a su certificado -> InvalidArgumentException', lanza(fn () => $sinCoincidir->generarCertificado($impostor), InvalidArgumentException::class));
comprobar('...y no deja certificado emitido', $sinCoincidir->getCertificado() === null);

echo "\n4. Firmar y verificar (T1.4)\n";
$datos = '{"puesto":"Desarrollador backend","experiencia":"3 años"}';
$firma = $usuario->firmar($datos);
comprobar('la firma es hexadecimal de 512 caracteres (RSA 2048)', strlen($firma) === 512 && ctype_xdigit($firma));
comprobar('verificar() acepta la firma original', $usuario->verificar($datos, $firma));
comprobar('datos alterados -> firma inválida', !$usuario->verificar($datos . ' ', $firma));
comprobar('un bit alterado en la firma -> inválida', !$usuario->verificar($datos, ($firma[0] === 'a' ? 'b' : 'a') . substr($firma, 1)));
comprobar('firma mal formada (no hex) -> false, sin lanzar', !$usuario->verificar($datos, 'no-es-hexadecimal'));
comprobar('firma vacía -> false', !$usuario->verificar($datos, ''));
$otroUsuario = nuevoUsuario($admin);
comprobar('otro certificado -> firma inválida', !$verificador->verificarFirma($datos, $firma, $otroUsuario->getCertificado()));
comprobar('certificado ilegible -> false, sin lanzar', !$verificador->verificarFirma($datos, $firma, 'basura'));
comprobar('sin llave privada, firmar() lanza LogicException', lanza(fn () => (new FirmaElectronicaUser())->firmar('x'), LogicException::class));
comprobar('llave privada con basura, firmar() lanza InvalidArgumentException', lanza(function () {
    $u = new FirmaElectronicaUser();
    $u->setLlavePrivada('basura');
    $u->firmar('x');
}, InvalidArgumentException::class));

echo "\n5. Cadena de confianza (T1.5)\n";
comprobar('verificarFirma() válida contra el certificado adjunto', $verificador->verificarFirma($datos, $firma, $certUsuario));
comprobar('verificarCadena() válida contra el admin vigente', $verificador->verificarCadena($certUsuario, $certAdmin));
comprobar('los 3 chequeos en verdadero', $verificador->inspeccionarCadena($certUsuario, $certAdmin) === ['raiz_valida' => true, 'firmado_por_admin' => true, 'vigente' => true]);

$raizFalsa = nuevoAdmin();
$certFalso = nuevoUsuario($raizFalsa)->getCertificado();
$chequeos = $verificador->inspeccionarCadena($certFalso, $certAdmin);
comprobar('usuario firmado por OTRA autoridad -> firmado_por_admin falso', $chequeos['firmado_por_admin'] === false && $chequeos['raiz_valida'] === true);
comprobar('un certificado autofirmado de usuario no pasa como emitido por el admin', !$verificador->verificarCadena($raizFalsa->getCertificado(), $certAdmin));
comprobar('PEM ilegible -> false, sin lanzar', !$verificador->verificarCadena('basura', $certAdmin) && !$verificador->verificarCadena($certUsuario, 'basura'));

echo "\n6. Rotación del administrador (caso negativo del enunciado)\n";
$adminNuevo = nuevoAdmin();
comprobar('la firma vieja SIGUE siendo válida contra el certificado del usuario', $verificador->verificarFirma($datos, $firma, $certUsuario));
comprobar('pero el certificado ya NO fue emitido por el admin vigente', !$verificador->verificarCadena($certUsuario, $adminNuevo->getCertificado()));
comprobar('detalle: raíz nueva válida, firmado_por_admin falso', $verificador->inspeccionarCadena($certUsuario, $adminNuevo->getCertificado()) === ['raiz_valida' => true, 'firmado_por_admin' => false, 'vigente' => true]);

echo "\n7. Vigencia\n";
$llaveCaducada = openssl_pkey_new(['config' => __DIR__ . '/../app/Firma/openssl.cnf', 'private_key_bits' => 2048]);
$csr = openssl_csr_new(['commonName' => 'Caducado'], $llaveCaducada, ['config' => __DIR__ . '/../app/Firma/openssl.cnf', 'digest_alg' => 'sha512']);
// PHP 8.5 rechaza días negativos en openssl_csr_sign(). Con 0 días el
// certificado nace con notAfter == notBefore; al esperar un segundo ya está
// fuera de su periodo de vigencia.
$x509 = openssl_csr_sign($csr, $certAdmin, $admin->getLlavePrivada(), 0, ['config' => __DIR__ . '/../app/Firma/openssl.cnf', 'digest_alg' => 'sha512', 'x509_extensions' => 'v3_usuario']);
openssl_x509_export($x509, $certCaducado);
sleep(1);
$chequeos = $verificador->inspeccionarCadena($certCaducado, $certAdmin);
comprobar('certificado fuera de su periodo -> vigente falso (aunque la firma del admin sea correcta)', $chequeos['firmado_por_admin'] === true && $chequeos['vigente'] === false);
comprobar('verificarCadena() lo rechaza', !$verificador->verificarCadena($certCaducado, $certAdmin));

echo "\n8. Llaves privadas solo en memoria\n";
$usuario->setLlavePrivada(null);
$admin->setLlavePrivada(null);
comprobar('tras descartarla, getLlavePrivada() es null', $usuario->getLlavePrivada() === null && $admin->getLlavePrivada() === null);
comprobar('sin llave ya no se puede firmar', lanza(fn () => $usuario->firmar('x'), LogicException::class));
comprobar('la verificación sigue funcionando solo con el certificado', $usuario->verificar($datos, $firma));
$regenerado = nuevoUsuario(nuevoAdmin());
$certAntes = $regenerado->getCertificado();
$regenerado->generarLlaves();
comprobar('regenerar llaves descarta el certificado anterior', $regenerado->getCertificado() === null && $certAntes !== null);

echo "\nResultado: $pasaron correctas, $fallaron con falla.\n\n";
exit($fallaron === 0 ? 0 : 1);
