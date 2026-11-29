<?php

namespace Tests\Support;

/**
 * Lectura tipada de certificados y CSR para las pruebas.
 *
 * Intelephense 1.18.5 declara `subject` e `issuer` como `string` en el stub de
 * openssl_x509_parse(), pero en PHP real son arrays. Este trait centraliza el
 * tipado correcto para que el editor no marque P1006 al usar claves como 'CN'.
 */
trait ParseoCertificados
{
    /**
     * @return array{subject: array<string, string>, issuer: array<string, string>, info: array<string, mixed>}
     */
    protected function parsearCertificado(string $pem): array
    {
        $info = openssl_x509_parse($pem);
        $this->assertIsArray($info);

        // El stub de Intelephense tipa subject/issuer como string; en PHP real son arrays.
        /** @var array<string, string> $subject */
        $subject = (array) $info['subject'];
        /** @var array<string, string> $issuer */
        $issuer = (array) $info['issuer'];

        return [
            'subject' => $subject,
            'issuer' => $issuer,
            'info' => $info,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function subjectDeCsr(string $csrPem): array
    {
        $subject = openssl_csr_get_subject($csrPem);
        $this->assertIsArray($subject);

        /** @var array<string, string> $subject */
        return $subject;
    }
}
