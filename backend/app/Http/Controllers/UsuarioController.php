<?php

namespace App\Http\Controllers;

use App\Services\CertificadoUsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints del panel de usuario.
 *
 * El usuario obtiene un certificado firmado por el administrador. Si no existe
 * certificado de administrador, el endpoint falla con el error `SIN_CERT_ADMIN`.
 * La lógica vive en CertificadoUsuarioService; aquí solo se recibe, se valida y
 * se responde.
 */
class UsuarioController extends Controller
{
    /**
     * POST /api/usuarios/certificado  (multipart/form-data)
     *
     * Genera las llaves del usuario y su certificado firmado por el admin.
     * Devuelve los tres archivos en base64. La llave privada del admin llega como
     * archivo (`llave_admin`), se usa en memoria para firmar y se descarta: nunca
     * se guarda ni se escribe a disco (se lee con get(), jamás con store()).
     *
     * @bodyParam nombre string required Nombre del usuario. Example: María López
     * @bodyParam organizacion string required Área del titular (OU del certificado). Example: Ing. en Sistemas
     * @bodyParam correo string required Correo electrónico. Example: maria@acme.com
     * @bodyParam llave_admin file required Llave privada del administrador (PEM).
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
     *   "mensaje": "Todavía no existe un certificado de administrador. ..."
     * }
     * @response 422 {
     *   "ok": false,
     *   "codigo": "LLAVE_ADMIN_INVALIDA",
     *   "mensaje": "La llave privada del administrador no es válida o no corresponde al certificado vigente. ..."
     * }
     */
    public function generarCertificado(Request $request, CertificadoUsuarioService $servicio): JsonResponse
    {
        // Primero lo que bloquea todo: sin certificado de admin no hay nada que pedir.
        $certificadoAdmin = $servicio->obtenerCertificadoAdmin();

        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'organizacion' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255'],
            'llave_admin' => ['required', 'file', 'max:64'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'organizacion.required' => 'Escribe tu organización o área.',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'llave_admin.required' => 'Adjunta la llave privada del administrador.',
            'llave_admin.file' => 'La llave privada del administrador debe subirse como archivo.',
            'llave_admin.max' => 'El archivo de la llave privada es demasiado grande; no parece una llave.',
        ]);

        $archivos = $servicio->emitir(
            $request->only(['nombre', 'organizacion', 'correo']),
            $request->file('llave_admin')->get(),
            $certificadoAdmin,
        );

        return response()->json([
            'ok' => true,
            'archivos' => $archivos,
            'mensaje' => 'Certificado de usuario generado.',
        ]);
    }
}
