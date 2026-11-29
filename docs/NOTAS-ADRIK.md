# Notas — T2.1, T2.2 y T2.3 (flujo por folio)

Reemplaza el T2.x anterior. Copia las carpetas sobre tu clon respetando las rutas.

## Antes de correr nada: 3 pasos manuales

**1. Borra lo obsoleto** (no deben convivir con el flujo nuevo):
- El `UsuarioController.php` y `CertificadoUsuarioService.php` viejos se **sobrescriben** con los de este zip (mismo nombre), así que no queda nada que borrar.
- Si ya tenías `backend/scripts/probar-nucleo.php`, puedes dejarlo o quitarlo: Ulises cubre el núcleo con PHPUnit (T1.6 ya está marcada).

**2. Rutas** — en `backend/routes/api.php` (no lo sobrescribo porque no vi tu versión actual; Ulises le añadió rutas de admin). Reemplaza el grupo `usuarios`:

```php
Route::prefix('usuarios')->group(function () {
    Route::post('certificado/solicitud', [UsuarioController::class, 'solicitarCertificado']);
    Route::get('certificado/descargar', [UsuarioController::class, 'descargarCertificado']);
});
```

**3. Migración y `schema.sql`.** Corre `php artisan migrate`. El contenedor `db` de Docker **no** corre migraciones: carga `database/schema.sql`. Si ahí no está la tabla `solicitud_certificado` con la columna nueva, el flujo falla en Docker (T7.7). Añade a `solicitud_certificado`, después de `certificado_id`:

```sql
descargado_en TIMESTAMP NULL DEFAULT NULL,
```

(Y si `solicitud_certificado` todavía no está en `schema.sql`, es de Ulises, T3.6: avísale.)

## Cambios en archivos de Ulises (mínimos)

- `SolicitudCertificadoRepository`: **un método nuevo**, `marcarDescargado()` (UPDATE condicional `WHERE descargado_en IS NULL`; devuelve `true` solo a quien consume el folio). Lo demás del archivo es igual al suyo.
- No toqué el modelo `SolicitudCertificado`: `descargado_en` se lee como atributo y se escribe con `update()`.
- Migración **nueva** (archivo aparte): `2026_11_29_000001_add_descargado_en_...`. No edita la de él.

## Contrato para Alexis (T5.2.2, T5.2.3, T5.2.4)

**`POST /api/usuarios/certificado/solicitud`** — JSON o `FormData`: `nombre` (máx. 64), `organizacion` (máx. 64), `correo`.
```json
{ "ok": true, "folio": "<32 hex>", "archivos": { "llave_privada": "<base64>", "llave_publica": "<base64>" }, "mensaje": "..." }
```
La llave privada **no se conserva en el servidor**: si el usuario no la descarga, tiene que solicitar otra.

**`GET /api/usuarios/certificado/descargar?folio=&nombre=&correo=`**
```json
{ "ok": true, "archivos": { "certificado": "<base64>" }, "mensaje": "..." }
```

| Código | HTTP | Cuándo |
|---|---|---|
| `VALIDACION` | 422 | Falta un campo, correo mal formado o más de 64 caracteres |
| `FOLIO_INVALIDO` | 404 | El folio no existe **o** nombre/correo no coinciden (mismo mensaje a propósito) |
| `SOLICITUD_PENDIENTE` | 409 | El admin todavía no firma; el folio sigue vigente, se puede reintentar |
| `FOLIO_CADUCADO` | 410 | Ya se descargó una vez |
| `ERROR_CRIPTO` | 500 | Falló OpenSSL al generar las llaves |
| `CERTIFICADO_NO_DISPONIBLE` | 500 | Firmada pero sin certificado enlazado (no debería pasar) |

Nombre y correo se comparan sin distinguir mayúsculas ni espacios de más.

## Decisiones de diseño (para el reporte de Adrik)

- **Folio:** 128 bits aleatorios (`random_bytes(16)`), de un solo uso. Con el folio caducado, que aparezca en un log de acceso no sirve de nada.
- **Caducidad:** columna `descargado_en` y no un tercer valor del `enum` de `estado`: no se mezcla "firmado" con "ya descargado" y se evita `ALTER` de ENUM, que en MySQL y en SQLite (pruebas) se comporta distinto.
- **Atomicidad:** el folio se consume con un UPDATE condicional; dos descargas simultáneas no pueden ganar las dos.
- **Un intento con datos incorrectos no quema el folio:** si no, cualquiera que conociera un folio podría invalidar el certificado de otra persona.
- **Límite de 64 caracteres:** `commonName` y `organizationalUnitName` fallan en OpenSSL con más (error `string too long`). Se valida antes para dar un 422 claro en lugar de un 500.
- **`Cache-Control: no-store`** en ambas respuestas (llevan una llave privada o consumen un folio).
- Si la respuesta de descarga se pierde en el camino, el folio ya se consumió y hay que solicitar otro. Es consecuencia directa de "caducar tras la descarga".

## Pruebas

- `tests/Feature/UsuarioCertificadoEndpointTest.php` (10 tests, estilo de Ulises): solicitud, validaciones, folios distintos, pendiente, error genérico, flujo completo con verificación criptográfica contra el admin, folio caducado (T7.8), intento fallido que no quema el folio, comparación flexible y ruta vieja inexistente. La firma del admin se hace con `FirmaElectronicaAdmin::firmarCsrUsuario()` y los repositorios, sin depender del contrato HTTP de T3.8.
- **Estado de verificación:** la lógica del servicio se probó aquí con repositorios en memoria (12/12) y el núcleo con OpenSSL real. Estos feature tests **no se ejecutaron**: no pude instalar Laravel en mi entorno. Corre `php artisan test --filter=UsuarioCertificadoEndpointTest`; si alguno falla, pásame el mensaje.

## Para Ulises (aviso)

`AdminController::generarCertificado` valida `nombre` y `organizacion` con `max:255`. Con más de 64 caracteres OpenSSL falla (límite de CN/OU) y la respuesta sería un 500 en vez de un 422. Conviene bajarlos a `max:64` en su validación y en la del endpoint de firmar si aplica.
