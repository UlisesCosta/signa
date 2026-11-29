<?php

namespace App\Http\Controllers;

use App\Services\SolicitudCertificadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints de administrador para firmar solicitudes de certificado (flujo por folio).
 *
 * El admin lista las solicitudes pendientes y, por cada una, carga su llave
 * privada (temporal, nunca se guarda) para firmar el CSR del usuario.
 */
class SolicitudCertificadoController extends Controller
{
    /**
     * GET /api/admin/solicitudes-certificado
     *
     * Lista las solicitudes de certificado pendientes de firma.
     *
     * @response {
     *   "ok": true,
     *   "solicitudes": [
     *     {
     *       "id": 1,
     *       "nombre": "María López",
     *       "organizacion": "Ing. en Sistemas",
     *       "correo": "maria@acme.com",
     *       "estado": "pendiente",
     *       "fecha": "2026-11-28T09:30:00-06:00"
     *     }
     *   ]
     * }
     */
    public function index(SolicitudCertificadoService $servicio): JsonResponse
    {
        return response()->json([
            'ok' => true,
            ...$servicio->listarPendientes(),
        ]);
    }

    /**
     * POST /api/admin/solicitudes-certificado/{id}/firmar  (multipart/form-data)
     *
     * El admin firma el CSR de la solicitud con su llave privada, que llega como
     * archivo y se descarta de la memoria al terminar (nunca se guarda).
     *
     * @bodyParam llave_privada file required Llave privada del administrador (PEM).
     *
     * @response {
     *   "ok": true,
     *   "mensaje": "Certificado firmado correctamente.",
     *   "certificado_id": 1,
     *   "folio": "abc123..."
     * }
     * @response 404 {
     *   "ok": false,
     *   "codigo": "SOLICITUD_NO_ENCONTRADA",
     *   "mensaje": "La solicitud de certificado no existe."
     * }
     * @response 422 {
     *   "ok": false,
     *   "codigo": "LLAVE_ADMIN_INVALIDA",
     *   "mensaje": "La llave privada del administrador no es válida o no corresponde al certificado vigente."
     * }
     */
    public function firmar(Request $request, int $id, SolicitudCertificadoService $servicio): JsonResponse
    {
        $request->validate([
            'llave_privada' => ['required', 'file', 'max:64'],
        ], [
            'llave_privada.required' => 'Adjunta la llave privada del administrador.',
            'llave_privada.file' => 'La llave privada del administrador debe subirse como archivo.',
            'llave_privada.max' => 'El archivo de la llave privada es demasiado grande; no parece una llave.',
        ]);

        // La llave se lee en memoria (get()), jamás con store().
        $resultado = $servicio->firmar($id, $request->file('llave_privada')->get());

        return response()->json([
            'ok' => true,
            ...$resultado,
        ]);
    }
}
