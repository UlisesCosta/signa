<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\SolicitudEmpleoService;
use App\Services\SolicitudService;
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
    public function index(SolicitudService $servicio): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'solicitudes' => $servicio->listar(),
        ]);
    }

    /**
     * POST /api/solicitudes
     *
     * Recibe datos del formulario, la llave privada (archivo) y el certificado
     * (archivo) como FormData. Firma la solicitud y guarda datos, firma y certificado.
     *
     * La respuesta al usuario es neutra: no revela el resultado de las
     * verificaciones (eso queda reservado al administrador).
     *
     * @bodyParam datos array required Datos del formulario de solicitud.
     * @bodyParam llave_privada file required Archivo de llave privada (.pem).
     * @bodyParam certificado file required Archivo de certificado (.pem).
     *
     * @response 201 {
     *   "ok": true,
     *   "solicitud": { "id": 1, "fecha": "2026-11-27T09:30:00" },
     *   "mensaje": "Tu solicitud fue enviada correctamente y está pendiente de revisión."
     * }
     * @response 400 {
     *   "ok": false,
     *   "codigo": "ERROR_SOLICITUD",
     *   "mensaje": "No fue posible enviar la solicitud. Inténtalo nuevamente."
     * }
     *
     * Implementación real: T4.1 a T4.3 (Alexis).
     */
    public function store(Request $request, SolicitudEmpleoService $servicio): JsonResponse
    {
        $validado = $request->validate([
            'datos' => ['required'],
            'llave_privada' => ['required', 'file'],
            'certificado' => ['required', 'file'],
        ]);

        // `datos` viaja como texto JSON (FormData); debe decodificar a un objeto.
        $datos = is_array($validado['datos'])
            ? $validado['datos']
            : json_decode($validado['datos'], true);

        if (! is_array($datos)) {
            throw new ApiException('VALIDACION', 'Los datos del formulario no son un JSON válido.');
        }

        $solicitud = $servicio->registrar(
            $datos,
            (string) $request->file('llave_privada')->getContent(),
            (string) $request->file('certificado')->getContent(),
        );

        return response()->json([
            'ok' => true,
            'solicitud' => [
                'id' => $solicitud->id,
                'fecha' => $solicitud->fecha?->toIso8601String(),
            ],
            'mensaje' => 'Tu solicitud fue enviada correctamente y está pendiente de revisión.',
        ], 201);
    }
}
