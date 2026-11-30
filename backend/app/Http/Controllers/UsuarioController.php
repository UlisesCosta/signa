<?php

namespace App\Http\Controllers;

use App\Services\CertificadoUsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints del panel de usuario (flujo por folio, en dos pasos).
 *
 * 1. El usuario solicita su certificado y recibe un folio + sus llaves.
 * 2. El admin firma la solicitud (AdminController).
 * 3. El usuario descarga el certificado firmado con folio + nombre/correo.
 *
 * La lógica vive en CertificadoUsuarioService; aquí solo se recibe, se valida y
 * se responde. Ninguna llave privada se guarda: la del usuario solo viaja en la
 * respuesta del paso 1.
 */
class UsuarioController extends Controller
{
    /**
     * POST /api/usuarios/certificado/solicitud
     *
     * Genera las llaves del usuario y su CSR, guarda la solicitud como pendiente y
     * devuelve el folio junto con la llave privada y la pública (base64). La llave
     * privada no se conserva en el servidor: si el usuario la pierde, debe solicitar
     * un certificado nuevo.
     *
     * @bodyParam nombre string required Nombre del titular (máx. 64). Example: María López
     * @bodyParam organizacion string required Área del titular (máx. 64). Example: Ing. en Sistemas
     * @bodyParam correo string required Correo electrónico. Example: maria@acme.com
     *
     * @response {
     *   "ok": true,
     *   "folio": "9f2c0a7e51b34d8c8a1e6f0b7d3c2a44",
     *   "archivos": {
     *     "llave_privada": "<base64>",
     *     "llave_publica": "<base64>"
     *   },
     *   "mensaje": "Solicitud registrada. Guarda tu folio y tu llave privada."
     * }
     * @response 422 {
     *   "ok": false,
     *   "codigo": "VALIDACION",
     *   "mensaje": "Escribe tu nombre."
     * }
     */
    public function solicitarCertificado(Request $request, CertificadoUsuarioService $servicio): JsonResponse
    {
        // 64 caracteres es el máximo del estándar X.509 para CN y OU; con más, OpenSSL falla.
        $validado = $request->validate([
            'nombre' => ['required', 'string', 'max:64'],
            'organizacion' => ['required', 'string', 'max:64'],
            'correo' => ['required', 'email', 'max:255'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.max' => 'El nombre no puede tener más de 64 caracteres (límite del estándar de certificados).',
            'organizacion.required' => 'Escribe tu organización o área.',
            'organizacion.max' => 'La organización no puede tener más de 64 caracteres (límite del estándar de certificados).',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'El correo no tiene un formato válido.',
        ]);

        $resultado = $servicio->solicitar($validado);

        return $this->sinCache(response()->json([
            'ok' => true,
            'folio' => $resultado['folio'],
            'archivos' => $resultado['archivos'],
            'mensaje' => 'Solicitud registrada. Guarda tu folio y tu llave privada.',
        ]));
    }

    /**
     * GET /api/usuarios/certificado/descargar?folio=...&nombre=...&correo=...
     *
     * Devuelve el certificado firmado (base64) si el folio, el nombre y el correo
     * coinciden y el administrador ya firmó la solicitud. El folio caduca tras la
     * descarga: no se puede volver a usar.
     *
     * @queryParam folio string required Folio recibido al solicitar. Example: 9f2c0a7e51b34d8c8a1e6f0b7d3c2a44
     * @queryParam nombre string required Nombre capturado al solicitar. Example: María López
     * @queryParam correo string required Correo capturado al solicitar. Example: maria@acme.com
     *
     * @response {
     *   "ok": true,
     *   "archivos": { "certificado": "<base64>" },
     *   "mensaje": "Certificado descargado. El folio ya no se puede reutilizar."
     * }
     * @response 404 {
     *   "ok": false,
     *   "codigo": "FOLIO_INVALIDO",
     *   "mensaje": "El folio no existe o los datos no coinciden. ..."
     * }
     * @response 409 {
     *   "ok": false,
     *   "codigo": "SOLICITUD_PENDIENTE",
     *   "mensaje": "Tu certificado todavía no ha sido firmado por el administrador. ..."
     * }
     * @response 410 {
     *   "ok": false,
     *   "codigo": "FOLIO_CADUCADO",
     *   "mensaje": "Este folio ya se usó para descargar el certificado. ..."
     * }
     * @response 409 scenario="El administrador rotó su llave después de firmar" {
     *   "ok": false,
     *   "codigo": "CERTIFICADO_NO_VIGENTE",
     *   "mensaje": "El administrador regeneró su llave después de firmar tu certificado, ... El folio sigue activo: ..."
     * }
     */
    public function descargarCertificado(Request $request, CertificadoUsuarioService $servicio): JsonResponse
    {
        $validado = $request->validate([
            'folio' => ['required', 'string', 'max:64'],
            'nombre' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'string', 'max:255'],
        ], [
            'folio.required' => 'Escribe tu folio.',
            'nombre.required' => 'Escribe tu nombre.',
            'correo.required' => 'Escribe tu correo electrónico.',
        ]);

        $archivos = $servicio->descargar($validado['folio'], $validado['nombre'], $validado['correo']);

        return $this->sinCache(response()->json([
            'ok' => true,
            'archivos' => $archivos,
            'mensaje' => 'Certificado descargado. El folio ya no se puede reutilizar.',
        ]));
    }

    /**
     * Estas respuestas llevan material sensible o consumen un folio: que ningún
     * navegador ni intermediario las guarde.
     */
    private function sinCache(JsonResponse $respuesta): JsonResponse
    {
        return $respuesta->header('Cache-Control', 'no-store');
    }
}
