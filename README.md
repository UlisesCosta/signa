# Signa 

Sistema web de firma digital interno (proyecto final de Sistemas Operativos, Tema VI). Un **administrador** actúa como autoridad certificadora, los **usuarios** obtienen certificados firmados por él y **firman solicitudes de empleo**. El administrador revisa cada solicitud y verifica dos cosas por separado:

1. La firma de la solicitud es válida contra el certificado del usuario que la acompaña.
2. Ese certificado fue emitido por el administrador (verificación de la cadena de confianza).

- **Entrega oficial:** miércoles 9 de diciembre de 2026 (PDF + código vía Teams). **Meta interna:** miércoles 2 o jueves 3 de diciembre.
- **Equipo:** Ulises (líder), Adrik, Alexis, Kode, Rafa.
- Las tareas están en [`TASKS.md`](TASKS.md).

## Flujo general

1. **Panel de administrador:** genera su llave privada, llave pública y certificado autofirmado (se descargan los tres archivos). Puede regenerarlos, con advertencia de que invalida todos los certificados de usuario emitidos.
2. **Panel de usuario:** genera su llave privada, llave pública y certificado **firmado por el administrador**. Falla con mensaje claro si no existe certificado de administrador. Puede regenerarlos, con advertencia.
3. **Solicitud de empleo:** el usuario llena el formulario, sube su llave privada y su certificado; el sistema firma la solicitud y guarda datos, firma y certificado.
4. **Revisión:** el administrador ve las solicitudes y, por cada una, las dos verificaciones por separado.

## Reglas del proyecto

- **Nunca se almacena una llave privada** (ni del administrador ni de usuarios): se genera, se entrega para descarga y se descarta. Ni en BD, ni en disco, ni en logs, ni en sesión o caché.
- **Los certificados sí se guardan**, porque son información pública.
- **Sin inicio de sesión:** cualquiera accede al panel de administrador o al de usuario.
- **POO real:** herencia entre clases, getters y setters sobre propiedades privadas, una responsabilidad por clase y sin lógica duplicada.
- **UX cuidada:** mensajes de error entendibles, retroalimentación visual y un flujo que indique qué sigue.
- Todos los errores de la API usan este formato: `{ "ok": false, "codigo": "SIN_CERT_ADMIN", "mensaje": "Texto claro" }`.

## Stack

| Capa | Tecnología |
|---|---|
| Backend (API REST) | Laravel (PHP 8.2+), Eloquent, extensión OpenSSL de PHP |
| Frontend | Vue 3 + Vite, Vue Router, `fetch` nativo (sin Axios) |
| Base de datos | MySQL |
| Despliegue | Docker + docker-compose (`db`, `backend`, `frontend`) |

## Estructura del repositorio (monorepo)

```
notario-digital/
├── backend/                      Laravel
│   ├── app/Firma/                FirmaElectronica, FirmaElectronicaAdmin, FirmaElectronicaUser, VerificadorCadena
│   ├── app/Models/               Administrador, Usuario, Certificado, SolicitudEmpleo
│   ├── app/Repositories/         AdminRepository, UsuarioRepository, SolicitudRepository
│   ├── app/Http/Controllers/     AdminController, UsuarioController, SolicitudController
│   └── routes/api.php
├── frontend/                     Vue 3 + Vite
│   └── src/                      views/, components/, router/, services/api.js, mocks/
├── database/                     schema.sql, diagrama EER
├── docker/                       Dockerfiles y configuración de Nginx
├── docker-compose.yml
├── docs/                         reporte
├── README.md
└── TASKS.md
```

## Diseño de clases

```
abstract class FirmaElectronica
 ├── propiedades privadas: $nombre, $organizacion, $correo, $llavePrivada, $llavePublica, $certificado
 ├── getters y setters para todas
 ├── generarLlaves()                  común (openssl_pkey_new)
 ├── firmar($datos)                   común (openssl_sign)
 ├── verificar($datos, $firma)        común (openssl_verify)
 └── abstract generarCertificado()

class FirmaElectronicaAdmin extends FirmaElectronica   -> certificado autofirmado
class FirmaElectronicaUser  extends FirmaElectronica   -> certificado firmado por el admin
```

`VerificadorCadena` valida la firma contra el certificado adjunto y que ese certificado fue emitido por el administrador (`openssl_x509_verify`). Los controladores solo reciben la petición, llaman al servicio y devuelven JSON.

## API

| Ruta | Función |
|---|---|
| `GET /api/admin/estado` | Indica si existe certificado de administrador |
| `POST /api/admin/certificado` | Genera o regenera llaves y certificado autofirmado; devuelve los 3 archivos |
| `POST /api/usuarios/certificado` | Genera llaves y certificado firmado por el admin; error `SIN_CERT_ADMIN` si no hay certificado de admin |
| `POST /api/solicitudes` | Recibe datos, llave privada (archivo) y certificado (archivo); firma y guarda |
| `GET /api/solicitudes` | Lista solicitudes con sus dos verificaciones |

- Los 3 archivos se devuelven en JSON con el contenido en base64 y el frontend dispara las tres descargas.
- Los archivos subidos viajan como `FormData`. Para leer una llave subida se usa el contenido del request, nunca `store()`.
- Con `fetch`: no fijar `Content-Type` a mano en `FormData`, y revisar `response.ok` porque `fetch` no lanza error en 4xx/5xx.

## Base de datos (mínimo)

- `administrador`: id, nombre, organización, correo, fecha (sin llave privada).
- `certificado`: id, tipo (admin/usuario), PEM del certificado, llave pública PEM, huella, fecha, id del emisor, vigente.
- `usuario`: id, nombre, organización, correo, id de certificado.
- `solicitud_empleo`: id, id de usuario, datos, firma, id de certificado adjunto, fecha.

Regenerar el certificado de administrador marca el anterior como no vigente: las solicitudes viejas deben mostrar que su certificado ya no fue emitido por el administrador vigente.

## Entregables

- Código en este repositorio público (el enlace va dentro del PDF).
- Reporte PDF con la lógica del sistema y las decisiones de diseño.
- Diagrama EER y script SQL (`database/`).