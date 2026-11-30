# Signa

Sistema web de firma digital interno (proyecto final de Sistemas Operativos, Tema VI). Un **administrador** actúa como autoridad certificadora, los **usuarios** obtienen certificados firmados por él y **firman solicitudes de empleo**. El administrador revisa cada solicitud y verifica dos cosas por separado:

1. La firma de la solicitud es válida contra el certificado del usuario que la acompaña.
2. Ese certificado fue emitido por el administrador (verificación de la cadena de confianza).

- **Entrega oficial:** miércoles 9 de diciembre de 2026 (PDF + código vía Teams). **Meta interna:** miércoles 2 o jueves 3 de diciembre.
- **Equipo:** Ulises (líder), Adrik, Alexis, Kode, Rafa.
- Las tareas están en [`TASKS.md`](TASKS.md).

## Flujo general

1. **Panel de administrador:** genera su llave privada, llave pública y certificado autofirmado (se descargan los tres archivos). Solo el **certificado** (información pública) se guarda en la base de datos; la **llave privada se descarta**. Puede regenerarlos, con advertencia de que invalida todos los certificados de usuario emitidos.

2. **Emisión del certificado de usuario (por folio):** en dos pasos.
   - **Solicitud (usuario):** el usuario ingresa sus datos; el sistema genera su par de llaves + un CSR, guarda la solicitud como pendiente y devuelve un **folio** + la llave privada del usuario para descarga (que se descarta del servidor).
   - **Firma (admin):** el admin ve las solicitudes pendientes, carga **su llave privada** (temporal, nunca se guarda) y firma el CSR.
   - **Descarga (usuario):** el usuario ingresa su folio (+ nombre/correo) y descarga su certificado firmado; el folio se caduca tras la descarga (no se puede volver a usar).

3. **Solicitud de empleo:** el usuario llena el formulario, sube su llave privada y su certificado; el sistema comprueba que el certificado sea legible, que lo haya emitido el administrador vigente y que la llave corresponda a ese certificado, firma la solicitud y guarda datos, firma y certificado. Si el certificado quedó invalidado por una rotación de llave, el envío se rechaza con `CERTIFICADO_NO_VIGENTE` y el usuario debe renovar su certificado.

4. **Revisión:** el administrador ve las solicitudes y, por cada una, las dos verificaciones por separado (firma válida y cadena de confianza).

## Reglas del proyecto

- **Nunca se almacena una llave privada** (ni del administrador ni de usuarios). Solo existe en memoria durante la operación que la necesita: se genera (o se carga temporalmente como archivo), se usa y se descarta. Nunca en BD, disco, logs, sesión o caché.
- **Para firmar el certificado de un usuario**, el admin carga temporalmente su llave privada; el sistema la usa para firmar y la descarta de la memoria de trabajo al terminar.
- **Los certificados sí se guardan**, porque son información pública.
- **Sin inicio de sesión:** cualquiera accede al panel de administrador o al de usuario.
- **POO real:** herencia entre clases, getters y setters sobre propiedades privadas, una responsabilidad por clase y sin lógica duplicada.
- **UX cuidada:** mensajes de error entendibles, retroalimentación visual y un flujo que indique qué sigue.
- Todos los errores de la API usan este formato: `{ "ok": false, "codigo": "SIN_CERT_ADMIN", "mensaje": "Texto claro" }`.

## Stack

| Capa | Tecnología |
|---|---|
| Backend (API REST) | Laravel (PHP 8.3+), Eloquent, extensión OpenSSL de PHP |
| Frontend | Vue 3 + Vite, Vue Router, `fetch` nativo (sin Axios) |
| Base de datos | MySQL |
| Despliegue | Docker + docker-compose (`db`, `backend`, `frontend`) |
| Documentación de API | OpenAPI / Swagger UI (Scramble) |

## Requisitos previos

Para correr el proyecto **sin Docker** necesitás:

| Herramienta | Versión | Extensión / nota |
|---|---|---|
| PHP | 8.3+ | Extensiones: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `curl` |
| Composer | 2.x | Gestor de dependencias de PHP |
| Node.js | 20+ | Incluye `npm` |
| MySQL | 8.x | Base de datos |

Verificá que están instalados:

```bash
php -v
composer -V
node -v && npm -v
mysql --version
```

## Instalación y ejecución (sin Docker)

Hay tres archivos `.env.example` (uno por contexto). Copiá cada uno a su `.env` correspondiente:

| Archivo | Para qué | Variables |
|---|---|---|
| `backend/.env.example` | Configuración de Laravel | `APP_*`, `DB_*`, drivers |
| `frontend/.env.example` | Variables de Vite | `VITE_API_URL`, `VITE_USE_MOCKS` |
| `.env.example` (raíz) | Variables de docker-compose | `MYSQL_*` (solo si usás Docker) |

### 1. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
```

Editá `backend/.env` y configurá tu conexión a MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

### 2. Base de datos (MySQL)

Creá la base de datos y un usuario (o usá uno que ya tengas):

```sql
CREATE DATABASE signa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'signa'@'localhost' IDENTIFIED BY 'signa';
GRANT ALL PRIVILEGES ON signa.* TO 'signa'@'localhost';
FLUSH PRIVILEGES;
```

Con las credenciales ya en `.env`, corré las migraciones:

```bash
php artisan migrate
```

> El esquema también está en [`database/schema.sql`](database/schema.sql) y su diagrama EER en [`database/diagrama-eer.md`](database/diagrama-eer.md).

### 3. Frontend (Vue 3 + Vite)

```bash
cd frontend
npm install
cp .env.example .env          # opcional: poné VITE_USE_MOCKS=true para trabajar sin backend
npm run dev
```

### 4. Levantar los servicios

En **dos terminales**:

```bash
# Terminal 1 — backend (API en http://localhost:8000)
cd backend
php artisan serve

# Terminal 2 — frontend (app en http://localhost:5173)
cd frontend
npm run dev
```

Abrí http://localhost:5173. En desarrollo, Vite proxea `/api` al backend automáticamente.

### 5. Documentación de la API (Swagger)

Con el backend corriendo, la documentación OpenAPI está en:

- Swagger UI: http://localhost:8000/docs/api
- JSON: http://localhost:8000/docs/api.json

Se autogenera desde los controladores (Scramble) y se regenera sola al cambiar el código.

### 6. Pruebas del backend

Las pruebas usan MySQL y una base de datos separada, `signa_test`, para no tocar los datos de desarrollo. Se crea una sola vez:

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS signa_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Desde `backend/`, con las mismas credenciales MySQL de `.env`:

```bash
php artisan test
```

Las pruebas con base de datos aplican las migraciones y revierten los datos de cada caso. La configuración portable está en `backend/phpunit.xml.dist`; si existe un `phpunit.xml` local, este tiene prioridad.

## Comandos resumidos (orden)

```bash
# 1. Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate

# 2. Base de datos (una sola vez)
#    (creá la BD y el usuario, luego)
php artisan migrate

# 3. Frontend
cd ../frontend
npm install
cp .env.example .env

# 4. Correr (dos terminales)
#    T1: cd backend && php artisan serve
#    T2: cd frontend && npm run dev
```

## Estructura del repositorio (monorepo)

```
signa/
├── backend/                      Laravel
│   ├── app/Firma/                FirmaElectronica, FirmaElectronicaAdmin, FirmaElectronicaUser, VerificadorCadena, TextoCanonico
│   ├── app/Models/               Administrador, Usuario, Certificado, SolicitudEmpleo, SolicitudCertificado
│   ├── app/Repositories/         AdminRepository, UsuarioRepository, SolicitudRepository, SolicitudCertificadoRepository
│   ├── app/Services/             CertificadoAdminService, CertificadoUsuarioService, SolicitudService, SolicitudCertificadoService
│   ├── app/Http/Controllers/     AdminController, UsuarioController, SolicitudController, SolicitudCertificadoController
│   ├── app/Exceptions/           ApiException (formato unificado de errores)
│   ├── database/migrations/      migraciones del esquema
│   └── routes/api.php
├── frontend/                     Vue 3 + Vite
│   └── src/                      views/, components/, router/, services/api.js, mocks/, utils/
├── database/                     schema.sql, diagrama-eer.md
├── docker/                       Dockerfiles y configuración de Nginx/Supervisor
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

`VerificadorCadena` valida la firma contra el certificado adjunto y que ese certificado fue emitido por el administrador (`openssl_x509_verify`). Los controladores solo reciben la petición, llaman al repositorio/servicio y devuelven JSON.

## Especificación criptográfica (parámetros fijos)

Todo el criptosistema usa estos valores:

| Parámetro | Valor |
|---|---|
| Algoritmo de resumen | SHA-512 |
| Tamaño de llave | 2048 bits |
| Tipo de llave | RSA |
| Vigencia del certificado | 1825 días (5 años) |
| Firma de documentos | SHA-512, en hexadecimal |

**Campos del DN (subject) del certificado:**

| Campo | Valor | Origen |
|---|---|---|
| `countryName` | MX | Fijo (hardcoded) |
| `stateOrProvinceName` | Chiapas | Fijo (hardcoded) |
| `localityName` | Tuxtla Gutiérrez | Fijo (hardcoded) |
| `organizationName` | Instituto Tecnológico de Tuxtla Gutiérrez | Fijo (hardcoded) |
| `organizationalUnitName` | área del titular (ej. Ing. en Sistemas) | Campo "organización" del formulario |
| `commonName` | nombre del titular | Campo "nombre" del formulario |
| `emailAddress` | correo del titular | Campo "correo" del formulario |

- **Huella** del certificado: SHA-512 (128 caracteres hexadecimales).
- **Firma de documentos**: se guarda en hexadecimal (SHA-512), no en base64.
- **Verificación de cadena** (3 chequeos): la raíz es válida contra sí misma, el certificado del usuario fue firmado por el admin, y está dentro de su periodo de vigencia.

## API

| Ruta | Función |
|---|---|
| `GET /api/admin/estado` | Indica si existe certificado de administrador |
| `POST /api/admin/certificado` | Genera o regenera llaves y certificado autofirmado; devuelve los 3 archivos |
| `POST /api/usuarios/certificado/solicitud` | Genera el par de llaves + CSR del usuario, guarda la solicitud como pendiente y devuelve el **folio** + la llave privada para descarga |
| `GET /api/usuarios/certificado/descargar` | Recibe folio + nombre/correo y devuelve el certificado firmado; **caduca el folio** tras la descarga |
| `GET /api/admin/solicitudes-certificado` | Lista solicitudes de certificado pendientes |
| `POST /api/admin/solicitudes-certificado/{id}/firmar` | El admin firma el CSR con su llave privada (cargada temporalmente, nunca se guarda) |
| `POST /api/solicitudes` | Recibe datos, llave privada (archivo) y certificado (archivo); valida la cadena de confianza, firma y guarda |
| `GET /api/solicitudes` | Lista solicitudes con sus dos verificaciones |

- Los 3 archivos se devuelven en JSON con el contenido en base64 y el frontend dispara las tres descargas.
- Los archivos subidos viajan como `FormData`. Para leer una llave subida se usa el contenido del request, nunca `store()`.
- La llave privada del admin (al emitir un certificado de usuario) y la llave privada del usuario (al firmar una solicitud) viajan como archivo, se usan en memoria y se descartan: nunca se guardan ni se escriben a disco.
- Con `fetch`: no fijar `Content-Type` a mano en `FormData`, y revisar `response.ok` porque `fetch` no lanza error en 4xx/5xx.
- Documentación interactiva: http://localhost:8000/docs/api (con el backend corriendo).

### Códigos de error de los flujos de certificado

| Código | HTTP | Cuándo |
|---|---|---|
| `SIN_CERT_ADMIN` | 400 | No existe un certificado de administrador vigente |
| `ERROR_CRIPTO` | 500 | OpenSSL falló al generar llaves, firmar o verificar |
| `LLAVE_ADMIN_INVALIDA` | 422 | La llave privada del admin no corresponde a su certificado |
| `FOLIO_INVALIDO` | 404 | El folio no existe o el nombre/correo no coinciden |
| `FOLIO_CADUCADO` | 410 | El folio ya se usó para descargar el certificado |
| `SOLICITUD_PENDIENTE` | 409 | El folio todavía no fue firmado por el admin |
| `CERTIFICADO_INVALIDO` | 400 | El archivo del certificado no se pudo leer |
| `CERTIFICADO_NO_EMITIDO_POR_ADMIN` | 422 | Ese certificado no lo emitió este sistema |
| `CERTIFICADO_NO_VIGENTE` | 422 | El certificado se emitió con una llave de admin ya rotada (o el usuario regeneró la suya) |
| `LLAVE_INVALIDA` | 422 | La llave privada subida no corresponde al certificado adjunto |
| `VALIDACION` | 400 / 422 | Faltan datos o archivos, o el JSON de `datos` no decodifica |

## Base de datos (mínimo)

- `administrador`: id, nombre, organización, correo, fecha (sin llave privada).
- `certificado`: id, tipo (admin/usuario), PEM del certificado, llave pública PEM, huella (SHA-512), fecha, id del emisor, id del usuario, vigente.
- `usuario`: id, nombre, organización, correo, fecha.
- `solicitud_certificado`: id, folio (único), nombre, organización, correo, CSR (PEM), estado (`pendiente`/`firmado`), certificado_id, fecha.
- `solicitud_empleo`: id, id de usuario, datos, firma (hex SHA-512), id de certificado adjunto, fecha.

Ninguna tabla guarda llaves privadas: solo certificados (PEM) y llaves públicas, que son información pública. La llave privada existe únicamente en memoria durante la operación que la usa, y se descarta al terminar.

Regenerar el certificado de administrador marca el anterior como no vigente **y además invalida todos los certificados de usuario emitidos**: toda la cadena de confianza depende de esa llave. Las solicitudes guardadas antes de la rotación se conservan y la revisión las muestra con `cadena_valida: false`; un usuario cuyo certificado quedó invalidado ya no puede firmar una solicitud nueva hasta que el admin le firme otro (`CERTIFICADO_NO_VIGENTE`). Si el folio ya estaba firmado pero el usuario no lo había descargado, el admin lo vuelve a ver en "Certificados por firmar" (etiqueta *Requiere re-firma*) y lo firma otra vez con la llave nueva; un folio ya descargado no se reabre.

Documentación del esquema y del flujo: [`database/diagrama-eer.md`](database/diagrama-eer.md) (modelo EER) y [`database/flujo-bd.md`](database/flujo-bd.md) (flujo, tablas y ejemplo completo).

## Docker (todo el proyecto)

Requisito: **Docker Desktop instalado y corriendo**. En Windows, abrí Docker Desktop y esperá a que el engine esté disponible antes de ejecutar los comandos.

### Levantar todo desde cero

Desde la raíz del repositorio:

```bash
cp .env.example .env
docker compose up --build -d
docker compose ps
```

La primera vez tarda unos minutos (Composer y npm). Cuando `signa-db` figure `healthy` y `signa-backend` / `signa-frontend` en `Up`, abrí:

- **Frontend:** http://localhost:8080
- **API:** http://localhost:8000
- **Documentación (Scramble):** http://localhost:8000/docs/api
- **MySQL desde el host:** `localhost:3308` (usuario y contraseña de `.env`)

Para desarrollo local alcanzan los valores de `.env.example`; cambiá las contraseñas si vas a exponer los puertos.

### Servicios

| Servicio | Qué hace | Puerto host |
|---|---|---|
| `db` | MySQL 8. Carga `database/schema.sql` al crear el volumen. | `3308` |
| `backend` | Laravel + PHP-FPM + Nginx + Supervisor. | `8000` |
| `frontend` | Build de Vue servido por Nginx; redirige `/api` al backend. | `8080` |

### Datos y esquema

- `database/schema.sql` es la fuente de verdad para Docker: el contenedor `db` lo ejecuta **solo cuando el volumen está vacío**.
- El backend **no corre migraciones** en Docker.
- Si cambiás el esquema (migración nueva o `schema.sql`), recreá el volumen:

```bash
docker compose down -v
docker compose up --build -d
```

`down -v` borra la base; usalo solo en desarrollo.

- El backend guarda `vendor/` y `bootstrap/cache/` en volúmenes propios, así no depende de que el host tenga Composer ni de un cache local.

### Código y dependencias

- `backend/` está montado como bind mount: los cambios de PHP se ven al instante.
- Si cambiás `composer.json` / `composer.lock`, reconstruí el backend:

```bash
docker compose build --no-cache backend
docker compose up -d --force-recreate backend
```

- Si cambiás `package.json` / `package-lock.json`, reconstruí el frontend:

```bash
docker compose build --no-cache frontend
docker compose up -d --force-recreate frontend
```

### Logs, parar y ejecutar comandos

```bash
docker compose logs -f                 # todos los servicios
docker compose logs -f backend         # solo backend
docker compose down                    # parar (conserva la base)
docker compose down -v                 # parar y borrar la base
docker compose exec backend php artisan about
docker compose exec backend php artisan route:list --path=api
docker compose exec db mysql -usigna -p signa
```

### Problemas comunes

- **Puerto ocupado:** cambiá el lado izquierdo del mapeo en `docker-compose.yml` (`8000`, `8080` o `3308`).
- **El backend no arranca o falla un provider:** recreá los volúmenes con `docker compose down -v` y volvé a levantar.
- **Falta una tabla o columna nueva:** el volumen de MySQL ya existía; corré `docker compose down -v` y volvé a levantar.
- **No hay certificado de administrador:** el flujo de usuario responde `SIN_CERT_ADMIN`; primero generá el certificado desde el panel de administrador.

Verificación rápida:

```bash
curl http://localhost:8000/api/admin/estado
# {"ok":true,"existe":false} en una base nueva
```

## Entregables

- Código en este repositorio público (el enlace va dentro del PDF).
- Reporte PDF con la lógica del sistema y las decisiones de diseño.
- Diagrama EER y script SQL (`database/`).
