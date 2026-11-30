<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\SolicitudCertificadoController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Todas las rutas responden con el formato unificado:
|   éxito:  { "ok": true, ... }
|   error:  { "ok": false, "codigo": "...", "mensaje": "..." }
|
| En el esqueleto (sección 0) los controladores devuelven respuestas
| simuladas. La lógica real se implementa en las secciones 2, 3 y 4.
|
*/

Route::prefix('admin')->group(function () {
    Route::get('estado', [AdminController::class, 'estado']);
    Route::post('certificado', [AdminController::class, 'generarCertificado']);
    Route::get('solicitudes-certificado', [SolicitudCertificadoController::class, 'index']);
    Route::post('solicitudes-certificado/{id}/firmar', [SolicitudCertificadoController::class, 'firmar']);
});

Route::prefix('usuarios')->group(function () {
    Route::post('certificado/solicitud', [UsuarioController::class, 'solicitarCertificado']);
    Route::get('certificado/descargar', [UsuarioController::class, 'descargarCertificado']);
});

Route::prefix('solicitudes')->group(function () {
    Route::get('/', [SolicitudController::class, 'index']);
    Route::post('/', [SolicitudController::class, 'store']);
});
