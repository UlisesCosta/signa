# Signa

Sistema web de **firma digital interno**: un administrador actúa como autoridad
certificadora (CA) de la organización, los usuarios obtienen un certificado
firmado por él y firman solicitudes de empleo, y el administrador revisa cada
solicitud verificando **dos cosas por separado**: que la firma sea válida y que
el certificado lo haya emitido él.

Proyecto final de **Sistemas Operativos, Tema VI**. Entrega oficial: miércoles 9
de diciembre de 2026 (PDF + código vía Teams). Equipo: Ulises (líder), Adrik,
Alexis, Kode y Rafa. Las tareas están en [`TASKS.md`](TASKS.md).

---

## Índice

1. [Modelo de confianza](#1-modelo-de-confianza)
2. [Flujo general](#2-flujo-general)
3. [Decisiones de diseño](#3-decisiones-de-diseño)
4. [Arquitectura de carpetas](#4-arquitectura-de-carpetas)
5. [Stack y requisitos previos](#5-stack-y-requisitos-previos)
6. [Ejecutar sin Docker](#6-ejecutar-sin-docker)
7. [Ejecutar con Docker](#7-ejecutar-con-docker)
8. [API](#8-api)
9. [Códigos de error](#9-códigos-de-error)
10. [Base de datos](#10-base-de-datos)
11. [Diseño de clases (POO)](#11-diseño-de-clases-poo)
12. [Especificación criptográfica](#12-especificación-criptográfica)
13. [Pruebas](#13-pruebas)
14. [Problemas comunes](#14-problemas-comunes)
15. [Entregables](#15-entregables)

---

## 1. Modelo de confianza

La cadena es de **un solo nivel**: administrador (raíz) → usuario. No hay
autoridad pública por encima; estos certificados sirven para control interno,
para probar quién firmó dentro de la organización y que nadie alteró el
documento después.

| Rol | Qué hace |
|---|---|
| **Administrador** | Es la CA. Genera su llave privada, su llave pública y su certificado autofirmado. Firma los certificados de los usuarios y revisa las solicitudes. |
| **Usuario** | Obtiene su par de llaves, pide que el administrador le firme el certificado, y con ese certificado firma solicitudes de empleo. |

Tres ideas sostienen todo lo demás:

- La **llave privada** firma y nunca se comparte. La **llave pública** verifica.
- El **certificado** (X.509) ata una llave pública a una identidad y a una
  vigencia. Sin él, una llave pública es un archivo anónimo.
- **Verificar una firma no es lo mismo que verificar la cadena de confianza.**
  Lo primero pregunta si la matemática cierra; lo segundo, si la llave que
  verificó pertenece a quien dice pertenecer.

## 2. Flujo general

1. **El administrador se registra.** Ingresa nombre, organización y correo. El
   sistema genera su par de llaves RSA y su certificado **autofirmado**; los tres
   archivos se descargan automáticamente. Solo el **certificado** (y la llave
   pública) se guarda en la base: la llave privada se descarta.
2. **El usuario solicita su certificado.** Ingresa sus datos; el sistema genera su
   par de llaves y un **CSR**, guarda la solicitud como `pendiente` y le devuelve
   un **folio** junto con sus dos llaves para descarga. La llave privada del
   usuario tampoco queda en el servidor.
3. **El administrador firma el CSR.** Ve las solicitudes pendientes, carga
   temporalmente **su** llave privada (nunca se guarda) y firma. El certificado
   del usuario queda emitido por el administrador.
4. **El usuario descarga su certificado.** Con el folio + su nombre y correo,
   recibe el certificado firmado en `.crt`; el folio **caduca** al primer uso.
5. **El usuario firma una solicitud de empleo.** Como el sistema no conserva su
   llave, la vuelve a subir junto con su certificado. El sistema valida que el
   certificado siga siendo confiable, firma el texto canónico de los datos y
   guarda datos, firma y certificado.
6. **El administrador revisa.** Por cada solicitud ve dos resultados
   independientes: `firma_valida` (la firma corresponde a los datos y al
   certificado adjunto) y `cadena_valida` (ese certificado lo emitió él).

```
   ADMIN                                   USUARIO
     │                                       │
     │ 1. genera llaves + cert autofirmado   │
     ├──────────────► [BD: certificado]      │
     │                                       │  2. solicita
     │                                       ├──► llaves + CSR ──► [BD: solicitud_certificado: pendiente]
     │                                       │◄── folio + 2 llaves
     │  3. firma el CSR                      │
     ├──────────────► [BD: certificado usuario, vigente]
     │                                       │  4. descarga con folio
     │                                       │◄── certificado .crt  (folio caduca)
     │                                       │  5. firma solicitud de empleo
     │                                       ├──► [BD: solicitud_empleo: datos + firma + certificado]
     │  6. revisa                            │
     ◄────────────── dos verificaciones ─────┘
```

## 3. Decisiones de diseño

| Decisión | Por qué |
|---|---|
| **La llave privada nunca se almacena** (ni de admin ni de usuario) | Es el secreto. Se genera o se sube, se usa en memoria y se descarta. No hay columna para ella, no se escribe a disco, no se loguea. |
| **Los certificados sí se guardan** | Son información pública: no revelan ningún secreto y hacen falta como referencia de confianza. |
| **Flujo por folio en dos pasos** | El usuario y el administrador trabajan en momentos distintos y ninguno de los dos está en línea al mismo tiempo. El folio es el identificador público que conecta las dos mitades sin que el usuario necesite credenciales (el sistema no tiene login). |
| **El folio caduca al primer uso** | Evita que un folio filtrado se reutilice para bajar certificados ajenos. La caducidad se implementa con un `UPDATE` condicional, así dos descargas simultáneas no pueden ganar las dos. |
| **`certificado.vigente` como lista de revocación** | Rotar la llave del administrador rompe la cadena. La criptografía sola no puede saberlo (una firma vieja sigue siendo válida para siempre), así que hace falta **estado**: el flag `vigente`. Es el equivalente interno de una CRL. |
| **Al rotar, se invalidan todos los certificados de usuario** | Toda la cadena depende de la llave raíz. Ver [§12](#12-especificación-criptográfica) y [`database/diagrama-eer.md`](database/diagrama-eer.md). |
| **Formato de error unificado** `{ "ok": false, "codigo": "...", "mensaje": "..." }` | El frontend traduce por `codigo` y muestra `mensaje` al usuario, sin “Error 500” pelado. |
| **POO con herencia real** | `FirmaElectronica` (abstracta) → `FirmaElectronicaAdmin` / `FirmaElectronicaUser`, con propiedades privadas y getters/setters. Lo pide el enunciado y se evalúa. |
| **`TextoCanonico` compartido** | Firmar y verificar tienen que serializar los datos exactamente igual. Una sola función evita duplicar la lógica en dos lugares (y que se desincronicen). |
| **Certificados en `.crt`, llaves en `.key` / `.pem`** | `.crt` es lo que los sistemas operativos reconocen al importar un certificado; `.key` deja claro cuál archivo es el secreto. |
| **Sin inicio de sesión** | Es un requisito del enunciado: cualquiera accede a los dos paneles. |

## 4. Arquitectura de carpetas

```
signa/
├── backend/                        API REST en Laravel
│   ├── app/Firma/                  Núcleo criptográfico (OpenSSL)
│   │   ├── FirmaElectronica.php        clase abstracta: llaves, firmar, verificar, CSR
│   │   ├── FirmaElectronicaAdmin.php   certificado autofirmado (es la raíz)
│   │   ├── FirmaElectronicaUser.php    certificado firmado por el admin
│   │   ├── VerificadorCadena.php       las dos verificaciones
│   │   ├── TextoCanonico.php           serialización estable de lo que se firma
│   │   └── openssl.cnf                 extensiones X.509 que usa OpenSSL
│   ├── app/Services/               reglas de negocio (una responsabilidad por clase)
│   │   ├── CertificadoAdminService.php      estado, generación y rotación del admin
│   │   ├── CertificadoUsuarioService.php    flujo por folio: solicitar y descargar
│   │   ├── SolicitudCertificadoService.php  el admin firma el CSR
│   │   ├── SolicitudEmpleoService.php       firmar y guardar una solicitud de empleo
│   │   └── SolicitudService.php             revisión: las dos verificaciones
│   ├── app/Repositories/           acceso a datos (Eloquent), sin reglas de negocio
│   │   ├── AdminRepository.php
│   │   ├── UsuarioRepository.php
│   │   ├── SolicitudCertificadoRepository.php
│   │   └── SolicitudRepository.php
│   ├── app/Http/Controllers/       solo reciben la petición y devuelven JSON
│   │   ├── AdminController.php
│   │   ├── UsuarioController.php
│   │   ├── SolicitudCertificadoController.php
│   │   └── SolicitudController.php
│   ├── app/Models/                 Administrador, Usuario, Certificado,
│   │                               SolicitudEmpleo, SolicitudCertificado
│   ├── app/Exceptions/ApiException.php   error de negocio → formato unificado
│   ├── bootstrap/app.php           manejador global de errores de la API
│   ├── database/migrations/        migraciones del esquema
│   ├── routes/api.php              las 8 rutas
│   └── tests/                      Unit (cripto), Feature (endpoints y flujos)
├── frontend/                       Vue 3 + Vite
│   └── src/
│       ├── views/                      una vista por área (admin, usuario, revisión)
│       ├── components/                 campos, alertas, badges, modal, file-drop
│       ├── layouts/                    armazón de cada panel
│       ├── router/                     rutas del SPA
│       ├── services/api.js             cliente `fetch` (y switch de mocks)
│       ├── mocks/                      respuestas simuladas para trabajar sin backend
│       └── utils/descargas.js          dispara las descargas desde base64
├── database/                       schema.sql, diagrama-eer.md, flujo-bd.md
├── docker/                         Dockerfiles y configuración de Nginx / Supervisor
├── docs/                           notas y material del reporte
├── docker-compose.yml
├── README.md
└── TASKS.md
```

La regla de capas es fija: **controller → service → repository → modelo**. El
controller no sabe SQL ni reglas; el repository no sabe de criptografía; el
service no arma respuestas HTTP.

## 5. Stack y requisitos previos

| Capa | Tecnología |
|---|---|
| Backend (API REST) | Laravel (PHP 8.3+), Eloquent, extensión OpenSSL de PHP |
| Frontend | Vue 3 + Vite, Vue Router, `fetch` nativo (sin Axios) |
| Base de datos | MySQL 8 |
| Despliegue | Docker + docker-compose (`db`, `backend`, `frontend`) |
| Documentación de API | OpenAPI / Swagger UI (Scramble) |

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

## 6. Ejecutar sin Docker

Hay tres archivos `.env.example` (uno por contexto). Copiá cada uno a su `.env`
correspondiente:

| Archivo | Para qué | Variables |
|---|---|---|
| `backend/.env.example` | Configuración de Laravel | `APP_*`, `DB_*`, drivers |
| `frontend/.env.example` | Variables de Vite | `VITE_API_URL`, `VITE_USE_MOCKS` |
| `.env.example` (raíz) | Variables de docker-compose | `MYSQL_*` (solo si usás Docker) |

### 6.1 Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
```

Editá `backend/.env` y configurá tu conexión a MySQL (`DB_DATABASE`,
`DB_USERNAME`, `DB_PASSWORD`).

### 6.2 Base de datos (MySQL)

Creá la base y un usuario (o usá uno que ya tengas):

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

> El esquema también está en [`database/schema.sql`](database/schema.sql), el
> diagrama EER en [`database/diagrama-eer.md`](database/diagrama-eer.md) y el
> recorrido de datos en [`database/flujo-bd.md`](database/flujo-bd.md).

### 6.3 Frontend (Vue 3 + Vite)

```bash
cd frontend
npm install
cp .env.example .env          # opcional: poné VITE_USE_MOCKS=true para trabajar sin backend
npm run dev
```

### 6.4 Levantar los servicios

En **dos terminales**:

```bash
# Terminal 1 — backend (API en http://localhost:8000)
cd backend
php artisan serve

# Terminal 2 — frontend (app en http://localhost:5173)
cd frontend
npm run dev
```

Abrí http://localhost:5173. En desarrollo, Vite proxea `/api` al backend.

### 6.5 Documentación de la API (Swagger)

Con el backend corriendo:

- Swagger UI: http://localhost:8000/docs/api
- JSON: http://localhost:8000/docs/api.json

Se autogenera desde los controladores (Scramble) y se regenera sola al cambiar
el código.

### 6.6 Pruebas del backend

Las pruebas usan MySQL y una base aparte, `signa_test`, para no tocar los datos
de desarrollo. Se crea una sola vez:

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS signa_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Desde `backend/`, con las mismas credenciales MySQL de `.env`:

```bash
php artisan test
```

Las pruebas con base de datos aplican las migraciones y revierten los datos de
cada caso. La configuración portable está en `backend/phpunit.xml.dist`; si
existe un `phpunit.xml` local, este tiene prioridad.

### 6.7 Comandos resumidos (en orden)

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

## 7. Ejecutar con Docker

Requisito: **Docker Desktop instalado y corriendo**. En Windows, abrí Docker
Desktop y esperá a que el engine esté disponible antes de ejecutar los comandos.

### 7.1 Levantar todo desde cero

Desde la raíz del repositorio:

```bash
cp .env.example .env
docker compose up --build -d
docker compose ps
```

La primera vez tarda unos minutos (Composer y npm). Cuando `signa-db` figure
`healthy` y `signa-backend` / `signa-frontend` en `Up`, abrí:

- **Frontend:** http://localhost:8080
- **API:** http://localhost:8000
- **Documentación (Scramble):** http://localhost:8000/docs/api
- **MySQL desde el host:** `localhost:3308` (usuario y contraseña de `.env`)

Para desarrollo local alcanzan los valores de `.env.example`; cambiá las
contraseñas si vas a exponer los puertos.

### 7.2 Servicios

| Servicio | Qué hace | Puerto host |
|---|---|---|
| `db` | MySQL 8. Carga `database/schema.sql` al crear el volumen. | `3308` |
| `backend` | Laravel + PHP-FPM + Nginx + Supervisor. | `8000` |
| `frontend` | Build de Vue servido por Nginx; redirige `/api` al backend. | `8080` |

### 7.3 Datos y esquema

- `database/schema.sql` es la fuente de verdad para Docker: el contenedor `db` lo
  ejecuta **solo cuando el volumen está vacío**.
- El backend **no corre migraciones** en Docker.
- Si cambiás el esquema (migración nueva o `schema.sql`), recreá el volumen:

```bash
docker compose down -v
docker compose up --build -d
```

`down -v` borra la base; usalo solo en desarrollo.

- El backend guarda `vendor/` y `bootstrap/cache/` en volúmenes propios, así no
  depende de que el host tenga Composer ni de un cache local.

### 7.4 Código y dependencias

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

### 7.5 Logs, parar y ejecutar comandos

```bash
docker compose logs -f                 # todos los servicios
docker compose logs -f backend         # solo backend
docker compose down                    # parar (conserva la base)
docker compose down -v                 # parar y borrar la base
docker compose exec backend php artisan about
docker compose exec backend php artisan route:list --path=api
docker compose exec db mysql -usigna -p signa
```

## 8. API

| Método y ruta | Función |
|---|---|
| `GET /api/admin/estado` | Indica si existe certificado de administrador vigente |
| `POST /api/admin/certificado` | Genera o regenera llaves y certificado autofirmado; devuelve los 3 archivos |
| `POST /api/usuarios/certificado/solicitud` | Genera el par de llaves + CSR, guarda la solicitud como pendiente y devuelve el **folio** + las llaves del usuario |
| `GET /api/usuarios/certificado/descargar` | Recibe folio + nombre/correo y devuelve el certificado firmado; **caduca el folio** |
| `GET /api/admin/solicitudes-certificado` | Lista las solicitudes de certificado que esperan firma |
| `POST /api/admin/solicitudes-certificado/{id}/firmar` | El admin firma el CSR con su llave privada (temporal, nunca se guarda) |
| `POST /api/solicitudes` | Recibe datos, llave privada y certificado; valida la cadena, firma y guarda |
| `GET /api/solicitudes` | Lista las solicitudes con sus dos verificaciones |

Convenciones:

- Los 3 archivos se devuelven en JSON con el contenido en **base64** y el frontend
  dispara las descargas (certificado en `.crt`, llaves en `.key` / `.pem`).
- Los archivos subidos viajan como `FormData`. Para leerlos se usa el contenido
  del request (`getContent()` / `get()`), **nunca** `store()`.
- Con `fetch`: no fijar `Content-Type` a mano en `FormData`, y revisar
  `response.ok` porque `fetch` no lanza error en 4xx/5xx.

## 9. Códigos de error

Todos los errores de la API usan el mismo formato:
`{ "ok": false, "codigo": "SIN_CERT_ADMIN", "mensaje": "Texto claro" }`.

| Código | HTTP | Cuándo |
|---|---|---|
| `SIN_CERT_ADMIN` | 400 | No existe un certificado de administrador vigente |
| `ERROR_CRIPTO` | 500 | OpenSSL falló al generar llaves, firmar o verificar |
| `LLAVE_ADMIN_INVALIDA` | 422 | La llave privada del admin no corresponde a su certificado vigente |
| `FOLIO_INVALIDO` | 404 | El folio no existe o el nombre/correo no coinciden |
| `FOLIO_CADUCADO` | 410 | El folio ya se usó para descargar el certificado |
| `SOLICITUD_PENDIENTE` | 409 | El folio todavía no fue firmado por el admin |
| `SOLICITUD_YA_FIRMADA` | 422 | El folio ya se firmó (o ya se descargó y no se reabre) |
| `CERTIFICADO_NO_DISPONIBLE` | 500 | La solicitud figura firmada pero no se encontró el certificado |
| `CERTIFICADO_INVALIDO` | 400 | El archivo del certificado no se pudo leer |
| `CERTIFICADO_NO_EMITIDO_POR_ADMIN` | 422 | Ese certificado no lo emitió este sistema |
| `CERTIFICADO_NO_VIGENTE` | 422 / 409 | Se emitió con una llave de admin ya rotada (o el usuario regeneró la suya) |
| `LLAVE_INVALIDA` | 422 | La llave privada subida no corresponde al certificado adjunto |
| `VALIDACION` | 400 / 422 | Faltan datos o archivos, o el JSON de `datos` no decodifica |

## 10. Base de datos

Cinco tablas de dominio. Ninguna guarda llaves privadas: solo certificados (PEM)
y llaves públicas, que son información pública.

| Tabla | Guarda |
|---|---|
| `administrador` | id, nombre, organización, correo, fecha. Es único: se sobrescribe al regenerar. |
| `usuario` | id, nombre, organización, correo, fecha. Se identifica por correo. |
| `certificado` | id, tipo (`admin`/`usuario`), PEM del certificado, llave pública PEM, huella (SHA-512), fecha, `emisor_id`, `usuario_id`, `vigente`. |
| `solicitud_certificado` | id, `folio` (único), nombre, organización, correo, CSR (PEM), estado (`pendiente`/`firmado`), `certificado_id`, `descargado_en`, fecha. |
| `solicitud_empleo` | id, `usuario_id`, `datos` (JSON), `firma` (hex SHA-512), `certificado_id`, fecha. |

Dos reglas que explican el resto del esquema:

- **`certificado.usuario_id` es nullable** para conservar el historial: cuando un
  usuario regenera su certificado, el anterior queda guardado y `vigente = false`.
  El usuario **no** tiene `certificado_id` para no crear una FK circular.
- **`certificado.emisor_id` apunta al administrador** que emitió el certificado.
  Es la referencia de la cadena de confianza.

**Rotación:** regenerar el certificado del administrador marca el anterior como no
vigente **y además invalida todos los certificados de usuario emitidos**: toda la
cadena depende de esa llave. Las solicitudes ya guardadas se conservan y la
revisión las muestra con `cadena_valida: false`. Si un folio ya estaba firmado
pero el usuario no lo había descargado, vuelve a la lista de pendientes para que
el admin lo firme otra vez; un folio ya descargado no se reabre.

## 11. Diseño de clases (POO)

```
abstract class FirmaElectronica
 ├── propiedades privadas: $nombre, $organizacion, $correo,
 │                          $llavePrivada, $llavePublica, $certificado
 ├── getters y setters para todas
 ├── generarLlaves()                  RSA 2048 + SHA-512 (openssl_pkey_new)
 ├── firmar(string $datos): string    openssl_sign → hexadecimal
 ├── verificar(string $datos, string $firma): bool
 ├── llaveCoincideConCertificado()    ¿la privada es la del certificado?
 ├── calcularHuella() / huellaDe()    SHA-512 del certificado
 ├── crearCsr()                       arma el CSR con los datos + llave pública
 ├── firmarCsr(string $csr, ...)      firma un CSR (emisor o autofirmado)
 └── abstract generarCertificado()

class FirmaElectronicaAdmin extends FirmaElectronica
 └── generarCertificado()             autofirmado: es la raíz de la cadena
     firmarCsrUsuario()               firma el CSR de un usuario con su llave

class FirmaElectronicaUser extends FirmaElectronica
 └── generarCertificado($emisor)      exige el emisor; nunca se autofirma
```

Fuera de la jerarquía:

- **`VerificadorCadena`** responde las dos preguntas de la revisión:
  `verificarFirma()` (¿la firma corresponde a los datos y al certificado?) y
  `verificarCadena()` → `inspeccionarCadena()` (¿la raíz es válida contra sí
  misma?, ¿el certificado lo firmó el admin?, ¿ambos están vigentes?).
- **`TextoCanonico`** serializa los datos de forma estable (claves ordenadas), para
  que firmar y verificar produzcan el mismo texto. Es la lógica que se comparte
  en vez de duplicarse.

## 12. Especificación criptográfica

Todo el criptosistema usa estos valores fijos:

| Parámetro | Valor |
|---|---|
| Algoritmo de resumen | SHA-512 |
| Tamaño de llave | 2048 bits |
| Tipo de llave | RSA |
| Vigencia del certificado | 1825 días (5 años) |
| Firma de documentos | SHA-512, guardada en hexadecimal (512 caracteres) |
| Huella del certificado | SHA-512 (128 caracteres hexadecimales) |

**Campos del DN (subject) del certificado:**

| Campo | Valor | Origen |
|---|---|---|
| `countryName` | MX | Fijo |
| `stateOrProvinceName` | Chiapas | Fijo |
| `localityName` | Tuxtla Gutiérrez | Fijo |
| `organizationName` | Instituto Tecnológico de Tuxtla Gutiérrez | Fijo |
| `organizationalUnitName` | área del titular (ej. Ing. en Sistemas) | Campo "organización" |
| `commonName` | nombre del titular | Campo "nombre" |
| `emailAddress` | correo del titular | Campo "correo" |

**Las tres verificaciones de la cadena** (`VerificadorCadena::inspeccionarCadena`):

| Chequeo | Cómo se hace | Naturaleza |
|---|---|---|
| `raiz_valida` | `openssl_x509_verify(certAdmin, certAdmin)` | criptografía |
| `firmado_por_admin` | `openssl_x509_verify(certUsuario, certAdmin)` | **criptografía: ésta responde “¿lo firmó el admin?”** |
| `vigente` | `openssl_x509_parse` + fechas contra `time()` | aritmética de fechas |

**Criptografía ≠ estado.** Que un certificado haya sido firmado por una llave de
admin es una verdad matemática permanente: rotar esa llave no rompe la firma
vieja. Lo que cambia es **cuál es el ancla vigente**, y eso no lo puede decir
ningún par de archivos X.509. Por eso el sistema guarda ese estado en
`certificado.vigente` (el equivalente interno a una CRL) y lo consulta junto con
la verificación criptográfica.

## 13. Pruebas

Las pruebas viven en `backend/tests/`:

- **Unit** (`FirmaElectronica*Test`, `VerificadorCadenaTest`, `TextoCanonicoTest`):
  el núcleo criptográfico, sin base de datos.
- **Feature** (`*EndpointTest`, `SolicitudesIndexTest`, `RotacionCertificadoAdminTest`,
  `ReFirmaCertificadoTest`): los flujos HTTP completos contra MySQL, incluidos los
  caminos de error (folio caducado, certificado ajeno, llave que no corresponde,
  rotación de llave).

```bash
cd backend && php artisan test
```

## 14. Problemas comunes

- **Puerto ocupado:** cambiá el lado izquierdo del mapeo en `docker-compose.yml`
  (`8000`, `8080` o `3308`).
- **El backend no arranca o falla un provider:** recreá los volúmenes con
  `docker compose down -v` y volvé a levantar.
- **Falta una tabla o columna nueva:** el volumen de MySQL ya existía; corré
  `docker compose down -v` y volvé a levantar.
- **Error `Data too long for column 'huella'`:** falta correr las migraciones en la
  base local. La huella es SHA-512 (128 caracteres), no SHA-256.
- **`SIN_CERT_ADMIN` al pedir un certificado:** todavía no hay certificado de
  administrador; generálo desde su panel primero.
- **`CERTIFICADO_NO_VIGENTE` al firmar una solicitud:** el administrador regeneró
  su llave después de emitir ese certificado. Solicitá uno nuevo con tu folio.

Verificación rápida:

```bash
curl http://localhost:8000/api/admin/estado
# {"ok":true,"existe":false} en una base nueva
```

## 15. Entregables

- Código en el repositorio público (el enlace va **dentro** del PDF).
- Reporte PDF con la lógica del sistema y las decisiones de diseño.
- Diagrama EER ([`database/diagrama-eer.md`](database/diagrama-eer.md)) y script
  SQL ([`database/schema.sql`](database/schema.sql)).
