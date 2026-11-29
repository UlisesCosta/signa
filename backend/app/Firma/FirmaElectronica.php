<?php

namespace App\Firma;

use InvalidArgumentException;
use LogicException;
use RuntimeException;

/**
 * Clase base de firma electrónica.
 *
 * Encapsula la identidad del titular (nombre, organización, correo) y el
 * material criptográfico (llave privada, llave pública y certificado) de forma
 * exclusivamente en memoria.
 *
 * IMPORTANTE (regla del README): la llave privada NUNCA se persiste. Solo se
 * genera, se entrega para descarga y se descarta. Esta clase la mantiene en una
 * propiedad privada durante la operación, jamás en BD, disco, logs, sesión o caché.
 * Ningún mensaje de excepción incluye material de llaves.
 *
 * Parámetros criptográficos fijos (README, "Especificación criptográfica"):
 * RSA 2048, digest SHA-512, certificados de 1825 días y firma en hexadecimal.
 */
abstract class FirmaElectronica
{
    /** Secciones de extensiones X.509 definidas en openssl.cnf. */
    protected const EXTENSIONES_CA = 'v3_ca';

    protected const EXTENSIONES_USUARIO = 'v3_usuario';

    private const BITS_LLAVE = 2048;

    private const DIGEST = 'sha512';

    private const ALGORITMO_FIRMA = OPENSSL_ALGO_SHA512;

    private const VIGENCIA_DIAS = 1825;

    private const RUTA_CONFIG = __DIR__ . '/openssl.cnf';

    /** Campos fijos del DN (subject) del certificado. */
    private const DN_FIJO = [
        'countryName' => 'MX',
        'stateOrProvinceName' => 'Chiapas',
        'localityName' => 'Tuxtla Gutiérrez',
        'organizationName' => 'Instituto Tecnológico de Tuxtla Gutiérrez',
    ];

    private string $nombre = '';

    private string $organizacion = '';

    private string $correo = '';

    private ?string $llavePrivada = null;

    private ?string $llavePublica = null;

    private ?string $certificado = null;

    public function __construct(string $nombre = '', string $organizacion = '', string $correo = '')
    {
        $this->nombre = $nombre;
        $this->organizacion = $organizacion;
        $this->correo = $correo;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function getOrganizacion(): string
    {
        return $this->organizacion;
    }

    public function setOrganizacion(string $organizacion): void
    {
        $this->organizacion = $organizacion;
    }

    public function getCorreo(): string
    {
        return $this->correo;
    }

    public function setCorreo(string $correo): void
    {
        $this->correo = $correo;
    }

    public function getLlavePrivada(): ?string
    {
        return $this->llavePrivada;
    }

    public function setLlavePrivada(?string $llavePrivada): void
    {
        $this->llavePrivada = $llavePrivada;
    }

    public function getLlavePublica(): ?string
    {
        return $this->llavePublica;
    }

    public function setLlavePublica(?string $llavePublica): void
    {
        $this->llavePublica = $llavePublica;
    }

    public function getCertificado(): ?string
    {
        return $this->certificado;
    }

    public function setCertificado(?string $certificado): void
    {
        $this->certificado = $certificado;
    }

    /**
     * Genera el par de llaves RSA 2048 (privada y pública, ambas en PEM).
     *
     * Reemplaza cualquier llave anterior y descarta el certificado previo, que
     * ya no corresponde al nuevo par.
     *
     * @throws RuntimeException Si OpenSSL no puede generar o exportar las llaves.
     */
    public function generarLlaves(): void
    {
        $llave = openssl_pkey_new($this->opcionesOpenssl() + [
            'private_key_bits' => self::BITS_LLAVE,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($llave === false) {
            throw new RuntimeException('No se pudo generar el par de llaves RSA.');
        }

        if (!openssl_pkey_export($llave, $privadaPem, null, $this->opcionesOpenssl())) {
            throw new RuntimeException('No se pudo exportar la llave privada.');
        }

        $detalles = openssl_pkey_get_details($llave);
        if ($detalles === false || empty($detalles['key'])) {
            throw new RuntimeException('No se pudo obtener la llave pública.');
        }

        $this->setLlavePrivada($privadaPem);
        $this->setLlavePublica($detalles['key']);
        $this->setCertificado(null);
    }

    /**
     * Firma datos con la llave privada (SHA-512) y devuelve la firma en hexadecimal.
     *
     * @throws LogicException           Si no hay llave privada cargada.
     * @throws InvalidArgumentException Si la llave privada no es válida.
     * @throws RuntimeException         Si OpenSSL falla al firmar.
     */
    public function firmar(string $datos): string
    {
        $llave = $this->cargarLlavePrivada();

        if (!openssl_sign($datos, $firmaBinaria, $llave, self::ALGORITMO_FIRMA)) {
            throw new RuntimeException('No se pudo firmar los datos.');
        }

        return bin2hex($firmaBinaria);
    }

    /**
     * Verifica una firma hexadecimal (SHA-512) contra los datos.
     *
     * Usa el certificado si está cargado (es lo que viaja con la solicitud) y,
     * si no, la llave pública. Una firma mal formada o un certificado ilegible
     * cuentan como firma inválida (false), no como error.
     *
     * @throws LogicException Si no hay ni certificado ni llave pública cargados.
     */
    public function verificar(string $datos, string $firma): bool
    {
        $material = $this->getCertificado() ?? $this->getLlavePublica();
        if ($material === null || $material === '') {
            throw new LogicException('No hay certificado ni llave pública para verificar la firma.');
        }

        if ($firma === '' || !ctype_xdigit($firma) || strlen($firma) % 2 !== 0) {
            return false;
        }

        $llave = openssl_pkey_get_public($material);
        if ($llave === false) {
            return false;
        }

        return openssl_verify($datos, hex2bin($firma), $llave, self::ALGORITMO_FIRMA) === 1;
    }

    /**
     * Indica si la llave privada cargada corresponde al certificado cargado.
     *
     * Devuelve false (sin lanzar) si alguno falta o es ilegible: sirve para
     * validar una llave subida como archivo antes de usarla para firmar.
     */
    public function llaveCoincideConCertificado(): bool
    {
        $certificado = $this->getCertificado();
        $privada = $this->getLlavePrivada();
        if (!$certificado || !$privada) {
            return false;
        }

        $llave = openssl_pkey_get_private($privada);
        if ($llave === false || openssl_x509_parse($certificado) === false) {
            return false;
        }

        return openssl_x509_check_private_key($certificado, $llave);
    }

    /**
     * Huella (fingerprint) SHA-512 del certificado: 128 caracteres hexadecimales.
     *
     * @throws LogicException Si todavía no hay certificado.
     */
    public function calcularHuella(): string
    {
        $certificado = $this->getCertificado();
        if ($certificado === null) {
            throw new LogicException('Todavía no hay certificado del cual calcular la huella.');
        }

        return self::huellaDe($certificado);
    }

    /**
     * Huella (fingerprint) SHA-512 de un certificado en PEM (128 caracteres hex).
     */
    public static function huellaDe(string $certificadoPem): string
    {
        $huella = openssl_x509_fingerprint($certificadoPem, self::DIGEST);
        if ($huella === false) {
            throw new RuntimeException('No se pudo calcular la huella del certificado.');
        }

        return $huella;
    }

    /**
     * Llave pública (PEM) contenida en un CSR.
     */
    public static function extraerLlavePublicaDeCsr(string $csrPem): string
    {
        $llave = openssl_csr_get_public_key($csrPem);
        if ($llave === false) {
            throw new RuntimeException('No se pudo leer la llave pública del CSR.');
        }

        $detalles = openssl_pkey_get_details($llave);
        if ($detalles === false || empty($detalles['key'])) {
            throw new RuntimeException('No se pudo obtener la llave pública del CSR.');
        }

        return $detalles['key'];
    }

    /**
     * Genera el certificado (autofirmado en el admin, firmado por el admin en el usuario).
     *
     * Cada subclase define quién lo firma y con qué extensiones; el trabajo
     * común está en emitirCertificado().
     */
    abstract public function generarCertificado();

    /**
     * Crea el CSR de esta entidad (llaves + datos del titular) y lo exporta en PEM.
     *
     * Se usa en el flujo por folio: el usuario crea su CSR (T2.1) y el admin lo
     * firma después con firmarCsr() (T3.8).
     *
     * @throws LogicException   Si no hay llave privada cargada.
     * @throws RuntimeException Si OpenSSL no puede crear o exportar el CSR.
     */
    public function crearCsr(): string
    {
        $llave = $this->cargarLlavePrivada();

        $csr = openssl_csr_new($this->nombreDistinguido(), $llave, $this->opcionesOpenssl());
        if ($csr === false) {
            throw new RuntimeException('No se pudo crear la solicitud de certificado.');
        }

        if (!openssl_csr_export($csr, $csrPem)) {
            throw new RuntimeException('No se pudo exportar la solicitud de certificado.');
        }

        return $csrPem;
    }

    /**
     * Firma un CSR con la llave privada y el certificado de esta entidad (emisor).
     *
     * Si esta entidad todavía no tiene certificado, el resultado es autofirmado
     * (el caso de la raíz). Se usa en T3.8 (el admin firma el CSR del usuario) y
     * como base de emitirCertificado().
     *
     * @param string $extensiones Sección de openssl.cnf (CA o usuario).
     *
     * @throws LogicException   Si no hay llave privada cargada.
     * @throws RuntimeException Si OpenSSL falla.
     */
    public function firmarCsr(string $csrPem, string $extensiones): string
    {
        $llave = $this->cargarLlavePrivada();
        $certificado = $this->getCertificado();

        $x509 = openssl_csr_sign(
            $csrPem,
            $certificado,
            $llave,
            self::VIGENCIA_DIAS,
            $this->opcionesOpenssl($extensiones),
            random_int(1, PHP_INT_MAX),
        );
        if ($x509 === false) {
            throw new RuntimeException('No se pudo firmar el certificado.');
        }

        if (!openssl_x509_export($x509, $pem)) {
            throw new RuntimeException('No se pudo exportar el certificado.');
        }

        return $pem;
    }

    /**
     * Crea el certificado X.509 de esta entidad y lo guarda en memoria.
     *
     * El CSR siempre se firma con la llave del titular. El certificado lo firma
     * el emisor: si no se indica, es autofirmado (la entidad es su propia raíz).
     *
     * @param string                $extensiones Sección de openssl.cnf (CA o usuario).
     * @param FirmaElectronica|null $emisor      Entidad con llave privada y certificado que firma.
     * @return string Certificado en PEM.
     *
     * @throws LogicException           Si falta la llave privada del titular.
     * @throws InvalidArgumentException Si una llave no es válida.
     * @throws RuntimeException         Si OpenSSL falla.
     */
    protected function emitirCertificado(string $extensiones, ?FirmaElectronica $emisor = null): string
    {
        if ($emisor !== null && $emisor->getCertificado() === null) {
            throw new InvalidArgumentException('El emisor no tiene certificado.');
        }

        $csr = $this->crearCsr();

        $firmante = $emisor ?? $this;
        $pem = $firmante->firmarCsr($csr, $extensiones);

        $this->setCertificado($pem);

        return $pem;
    }

    /**
     * DN (subject) del certificado: campos fijos + datos del titular.
     */
    private function nombreDistinguido(): array
    {
        return self::DN_FIJO + [
            'organizationalUnitName' => $this->getOrganizacion(),
            'commonName' => $this->getNombre(),
            'emailAddress' => $this->getCorreo(),
        ];
    }

    /**
     * Opciones comunes de OpenSSL (config propia y SHA-512).
     */
    private function opcionesOpenssl(?string $extensiones = null): array
    {
        $opciones = [
            'config' => self::RUTA_CONFIG,
            'digest_alg' => self::DIGEST,
        ];

        if ($extensiones !== null) {
            $opciones['x509_extensions'] = $extensiones;
        }

        return $opciones;
    }

    /**
     * @return \OpenSSLAsymmetricKey
     *
     * @throws LogicException           Si no hay llave privada cargada.
     * @throws InvalidArgumentException Si no tiene un formato válido.
     */
    private function cargarLlavePrivada()
    {
        $pem = $this->getLlavePrivada();
        if ($pem === null || $pem === '') {
            throw new LogicException('No hay una llave privada cargada.');
        }

        $llave = openssl_pkey_get_private($pem);
        if ($llave === false) {
            throw new InvalidArgumentException('La llave privada no tiene un formato válido.');
        }

        return $llave;
    }
}
