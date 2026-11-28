<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints del panel de administrador.
 *
 * El administrador es la autoridad certificadora: genera su par de llaves y su
 * certificado autofirmado. La lógica real se implementa en T3.2 y T3.3 (Ulises),
 * apoyada en el núcleo criptográfico de Adrik (T1.2).
 */
class AdminController extends Controller
{
    /**
     * GET /api/admin/estado
     *
     * Indica si ya existe un certificado de administrador.
     *
     * @response {
     *   "ok": true,
     *   "existe": false
     * }
     *
     * Implementación real: T3.2 (Ulises), usando AdminRepository.
     */
    public function estado(): JsonResponse
    {
        // Respuesta simulada. La implementación real la hace Ulises en T3.2.
        return response()->json([
            'ok' => true,
            'existe' => false,
        ]);
    }

    /**
     * POST /api/admin/certificado
     *
     * Genera (o regenera) las llaves y el certificado autofirmado del admin.
     * Devuelve los tres archivos en base64: llave privada, llave pública y certificado.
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
     *
     * Implementación real: T3.3 (Ulises), usando FirmaElectronicaAdmin (T1.2 de Adrik).
     */
    public function generarCertificado(Request $request): JsonResponse
    {
        // Respuesta simulada. La implementación real la hace Ulises en T3.3.
        return response()->json([
            'ok' => true,
            'archivos' => [
                'llave_privada' => '',
                'llave_publica' => '',
                'certificado' => '',
            ],
            'mensaje' => 'Certificado de administrador generado (simulado).',
        ]);
    }
}
