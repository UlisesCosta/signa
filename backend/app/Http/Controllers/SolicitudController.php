<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints de solicitudes de empleo.
 *
 * Recibe el formulario junto con la llave privada y el certificado del usuario,
 * firma la solicitud y la guarda. El listado devuelve las dos verificaciones por
 * separado. La lógica real se implementa en T4.x (Alexis) y T3.5 (Ulises).
 */
class SolicitudController extends Controller
{
    /**
     * GET /api/solicitudes
     *
     * Lista las solicitudes con sus dos verificaciones por separado:
     *   1. firma válida contra el certificado adjunto
     *   2. certificado emitido por el administrador vigente
     *
     * @response {
     *   "ok": true,
     *   "solicitudes": [
     *     {
     *       "id": 1,
     *       "usuario": "María López",
     *       "datos": { "puesto": "Desarrolladora backend" },
     *       "fecha": "2026-11-27T09:30:00",
     *       "firma_valida": true,
     *       "cadena_valida": true
     *     }
     *   ]
     * }
     *
     * Implementación real: T3.5 (Ulises), con VerificadorCadena (T1.5 de Adrik).
     */
    public function index(): JsonResponse
    {
        // Respuesta simulada. La implementación real la hace Ulises en T3.5.
        return response()->json([
            'ok' => true,
            'solicitudes' => [],
        ]);
    }

    /**
     * POST /api/solicitudes
     *
     * Recibe datos del formulario, la llave privada (archivo) y el certificado
     * (archivo) como FormData. Firma la solicitud y guarda datos, firma y certificado.
     *
     * @bodyParam datos array required Datos del formulario de solicitud.
     * @bodyParam llave_privada file required Archivo de llave privada (.pem).
     * @bodyParam certificado file required Archivo de certificado (.pem).
     *
     * @response 201 {
     *   "ok": true,
     *   "solicitud": { "id": 1, "fecha": "2026-11-27T09:30:00" },
     *   "mensaje": "Solicitud firmada y guardada."
     * }
     * @response 400 {
     *   "ok": false,
     *   "codigo": "VALIDACION",
     *   "mensaje": "Datos inválidos."
     * }
     *
     * Implementación real: T4.1 a T4.3 (Alexis).
     */
    public function store(Request $request): JsonResponse
    {
        // Respuesta simulada. La implementación real la hace Alexis en T4.x.
        return response()->json([
            'ok' => true,
            'solicitud' => [
                'id' => 1,
                'fecha' => now()->toIso8601String(),
            ],
            'mensaje' => 'Solicitud firmada y guardada (simulado).',
        ]);
    }
}
