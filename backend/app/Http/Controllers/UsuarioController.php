<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints del panel de usuario.
 *
 * El usuario obtiene un certificado firmado por el administrador. Si no existe
 * certificado de administrador, el endpoint debe fallar con el error
 * `SIN_CERT_ADMIN`. La lógica real se implementa en T2.x (Adrik).
 */
class UsuarioController extends Controller
{
    /**
     * POST /api/usuarios/certificado
     *
     * Genera las llaves del usuario y su certificado firmado por el admin.
     * Devuelve los tres archivos en base64.
     *
     * @bodyParam nombre string required Nombre del usuario. Example: María López
     * @bodyParam organizacion string required Organización. Example: ACME
     * @bodyParam correo string required Correo electrónico. Example: maria@acme.com
     *
     * @response {
     *   "ok": true,
     *   "archivos": {
     *     "llave_privada": "<base64>",
     *     "llave_publica": "<base64>",
     *     "certificado": "<base64>"
     *   },
     *   "mensaje": "Certificado de usuario generado."
     * }
     * @response 400 {
     *   "ok": false,
     *   "codigo": "SIN_CERT_ADMIN",
     *   "mensaje": "No existe certificado de administrador."
     * }
     *
     * Implementación real: T2.1 a T2.4 (Adrik).
     */
    public function generarCertificado(Request $request): JsonResponse
    {
        // Respuesta simulada. La implementación real la hace Adrik en T2.x.
        return response()->json([
            'ok' => true,
            'archivos' => [
                'llave_privada' => '',
                'llave_publica' => '',
                'certificado' => '',
            ],
            'mensaje' => 'Certificado de usuario generado (simulado).',
        ]);
    }
}
