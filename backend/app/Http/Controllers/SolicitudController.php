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
     * @response 422 {
     *   "ok": false,
     *   "codigo": "CERTIFICADO_NO_VIGENTE",
     *   "mensaje": "Tu certificado ya no es válido: el administrador regeneró su llave y la cadena de confianza cambió. ..."
     * }
     *
     * Implementación real: T4.1 a T4.3 (Alexis) + validación de la cadena de
     * confianza contra el certificado de administrador vigente.
     */
    public function store(Request $request, SolicitudEmpleoService $servicio): JsonResponse
    {
        $validado = $request->validate([
            'datos' => ['required'],
            'llave_privada' => ['required', 'file'],
            'certificado' => ['required', 'file'],
        ], [
            'datos.required' => 'Faltan los datos de la solicitud.',
            'llave_privada.required' => 'Sube tu llave privada para firmar la solicitud.',
            'llave_privada.file' => 'La llave privada debe ser un archivo.',
            'certificado.required' => 'Sube tu certificado.',
            'certificado.file' => 'El certificado debe ser un archivo.',
        ]);

        // `datos` viaja como texto JSON (FormData); debe decodificar a un objeto.
        $datos = is_array($validado['datos'])
            ? $validado['datos']
            : json_decode($validado['datos'], true);

        if (! is_array($datos)) {
            throw new ApiException('VALIDACION', 'Los datos del formulario no son un JSON válido.');
        }

        // Los archivos se leen en memoria: nunca se guardan en disco.
        $solicitud = $servicio->registrar(
            $datos,
            (string) $validado['llave_privada']->getContent(),
            (string) $validado['certificado']->getContent(),
        );

        return response()->json([
            'ok' => true,
            'solicitud' => [
                'id' => $solicitud->id,
                'fecha' => $solicitud->fecha?->toIso8601String(),
            ],
            'mensaje' => 'Solicitud firmada y guardada.',
        ], 201);
    }
}
