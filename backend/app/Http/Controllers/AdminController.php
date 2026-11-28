<?php

namespace App\Http\Controllers;

use App\Services\CertificadoAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints del panel de administrador.
 *
 * El administrador es la autoridad certificadora: genera su par de llaves y su
 * certificado autofirmado. La lógica vive en CertificadoAdminService; aquí solo
 * se recibe, se valida y se responde.
 */
class AdminController extends Controller
{
    /**
     * GET /api/admin/estado
     *
     * Indica si ya existe un certificado de administrador vigente y, si existe,
     * los datos con los que se generó.
     *
     * @response {
     *   "ok": true,
     *   "existe": false
     * }
     * @response {
     *   "ok": true,
     *   "existe": true,
     *   "administrador": { "nombre": "Juan Pérez", "organizacion": "ACME", "correo": "admin@acme.com" },
     *   "huella": "<sha512>",
     *   "fecha": "2026-11-28T09:30:00-06:00"
     * }
     */
    public function estado(CertificadoAdminService $servicio): JsonResponse
    {
        return response()->json([
            'ok' => true,
            ...$servicio->estado(),
        ]);
    }

    /**
     * POST /api/admin/certificado
     *
     * Genera (o regenera) las llaves y el certificado autofirmado del admin.
     * Devuelve los tres archivos en base64: llave privada, llave pública y certificado.
     * Regenerar invalida todos los certificados de usuario emitidos antes.
     *
     * @bodyParam nombre string required Nombre del administrador. Example: Juan Pérez
     * @bodyParam organizacion string required Organización. Example: ACME
     * @bodyParam correo string required Correo electrónico. Example: admin@acme.com
     *
     * @response {
     *   "ok": true,
     *   "archivos": {
     *     "llave_privada": "<base64>",
     *     "llave_publica": "<base64>",
     *     "certificado": "<base64>"
     *   },
     *   "mensaje": "Certificado de administrador generado."
     * }
     * @response 422 {
     *   "ok": false,
     *   "codigo": "VALIDACION",
     *   "mensaje": "Escribe el nombre del administrador."
     * }
     */
    public function generarCertificado(Request $request, CertificadoAdminService $servicio): JsonResponse
    {
        $validado = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'organizacion' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255'],
        ], [
            'nombre.required' => 'Escribe el nombre del administrador.',
            'organizacion.required' => 'Escribe la organización del administrador.',
            'correo.required' => 'Escribe el correo electrónico del administrador.',
            'correo.email' => 'El correo no tiene un formato válido.',
        ]);

        $archivos = $servicio->generar($validado);

        return response()->json([
            'ok' => true,
            'archivos' => $archivos,
            'mensaje' => 'Certificado de administrador generado.',
        ]);
    }
}
