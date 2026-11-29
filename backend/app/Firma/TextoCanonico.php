<?php

namespace App\Firma;

/**
 * Texto canónico de una solicitud de empleo.
 *
 * La firma solo es verificable si los datos se vuelven a serializar EXACTAMENTE
 * igual que cuando se firmaron. MySQL normaliza las claves de un objeto JSON y
 * el orden de las claves del formulario puede variar, así que se ordenan las
 * claves de cada objeto antes de codificar. Los arreglos conservan su orden.
 *
 * IMPORTANTE: T4.2 (Alexis) debe firmar el resultado de esta misma función.
 * No se debe reimplementar la serialización en otro lugar.
 */
final class TextoCanonico
{
    /**
     * @throws \JsonException Si los datos no se pueden codificar como JSON.
     */
    public static function serializar(array $datos): string
    {
        return json_encode(
            self::normalizar($datos),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private static function normalizar(mixed $valor): mixed
    {
        if (! is_array($valor)) {
            return $valor;
        }

        if (array_is_list($valor)) {
            return array_map(self::normalizar(...), $valor);
        }

        ksort($valor);

        foreach ($valor as $clave => $item) {
            $valor[$clave] = self::normalizar($item);
        }

        return $valor;
    }
}
