# Base de datos — flujo, tablas y ejemplo completo

Este documento explica, de forma general, **cómo participa la base de datos en el
flujo del sistema**, con un **ejemplo concreto de punta a punta** (hasta la
rotación de llaves) y la **explicación de cada tabla**.

Complementa a [`schema.sql`](schema.sql) (el script) y a
[`diagrama-eer.md`](diagrama-eer.md) (el modelo entidad-relación).

---

## 1. Visión general

La base de datos tiene **4 tablas** y una regla de oro:

> **Nunca se almacena una llave privada.** Ni en BD, disco, logs, sesión o caché.
> Solo se guardan los **certificados** y las **llaves públicas**, que son
> información pública.

```
administrador 1 ──── N certificado          (certificado.emisor_id)
usuario       1 ──── N certificado          (certificado.usuario_id)
usuario       1 ──── N solicitud_empleo     (solicitud_empleo.usuario_id)
certificado   1 ──── N solicitud_empleo     (solicitud_empleo.certificado_id)
```

La BD es **relacional**: cada tabla representa una entidad y las relaciones se
modelan con claves foráneas (FK). No hay tablas de autenticación (el sistema no
tiene inicio de sesión).

---

## 2. Flujo general y participación de la BD

El sistema tiene 4 etapas. En cada una, la BD **escribe** o **lee**:

| Etapa | Acción | ¿La BD escribe o lee? |
|---|---|---|
| 1. Admin genera su certificado | Guarda al admin y su certificado autofirmado | **Escribe** `administrador` + `certificado` |
| 2. Usuario genera su certificado | Guarda al usuario y su certificado firmado por el admin | **Escribe** `usuario` + `certificado` (lee el cert del admin) |
| 3. Usuario firma la solicitud | Guarda datos + firma + certificado adjunto | **Escribe** `solicitud_empleo` |
| 4. Admin revisa | Verifica firma y cadena por cada solicitud | **Lee** (no escribe nada) |

Lo importante:

- **Fase 1 y 2** persisten identidades y certificados (información pública).
- **Fase 3** persiste la evidencia de la firma: qué se firmó (`datos`), la firma
  (`firma`) y con qué certificado (`certificado_id`).
- **Fase 4** es de solo lectura: la verificación **no modifica** la BD. Se
  compara la firma contra el certificado adjunto y el certificado adjunto contra
  el certificado vigente del admin.

---

## 3. Ejemplo completo de punta a punta

Actores:

- **María** — administradora (autoridad certificadora), organización "ACME".
- **Juan** — usuario, organización "Globant".

### Paso 1 — María genera su certificado (autofirmado)

María llena el formulario. El sistema genera un par de llaves, crea el certificado
autofirmado y descarga los 3 archivos. **La llave privada se descarta.**

```sql
-- Tabla: administrador
INSERT INTO administrador (id, nombre, organizacion, correo)
VALUES (1, 'María Gómez', 'ACME', 'admin@acme.com');
-- fecha se llena automáticamente

-- Tabla: certificado
INSERT INTO certificado (id, tipo, emisor_id, usuario_id, certificado_pem, llave_publica_pem, huella, vigente)
VALUES (1, 'admin', 1, NULL, '<PEM Cert_admin>', '<PEM Kp_admin>', '<sha256>', 1);
```

> `emisor_id = 1` y `usuario_id = NULL`: el certificado es de la admin y está
> autofirmado (ella es su propia emisora).

### Paso 2 — Juan genera su certificado (firmado por María)

El sistema **primero verifica que exista un certificado vigente de admin**
(`certificado.id = 1`). Si no existiera, fallaría con `SIN_CERT_ADMIN`. Luego
genera el par de llaves de Juan y crea su certificado **firmado con la llave
privada de María**. La llave privada de Juan se descarta.

```sql
-- Tabla: usuario
INSERT INTO usuario (id, nombre, organizacion, correo)
VALUES (1, 'Juan Pérez', 'Globant', 'juan@globant.com');

-- Tabla: certificado
INSERT INTO certificado (id, tipo, emisor_id, usuario_id, certificado_pem, llave_publica_pem, huella, vigente)
VALUES (2, 'usuario', 1, 1, '<PEM Cert_juan>', '<PEM Kp_juan>', '<sha256>', 1);
```

> `emisor_id = 1` (lo firmó María) y `usuario_id = 1` (pertenece a Juan).

### Paso 3 — Juan firma la solicitud

Juan llena el formulario, sube su llave privada (`Kp_juan`) y su certificado
(`Cert_juan`). El sistema serializa los datos a un texto canónico, lo firma con
la llave privada y guarda la evidencia. **La llave privada se descarta de nuevo.**

```sql
-- Tabla: solicitud_empleo
INSERT INTO solicitud_empleo (id, usuario_id, datos, firma, certificado_id)
VALUES (
  1,
  1,
  '{"puesto":"Desarrollador backend","experiencia":"3 años"}',
  '<firma hex SHA-512 de los datos>',
  2
);
```

> `certificado_id = 2` guarda el certificado **exacto** con el que se firmó.

### Paso 4 — María revisa (solo lectura)

El sistema **lee** la solicitud y ejecuta dos verificaciones independientes:

1. **Firma válida**: re-serializa `datos` y verifica `firma` contra el certificado
   de Juan (`certificado.id = 2`). → ✅ **Válida**.
2. **Cadena de confianza**: verifica que el certificado de Juan (`id = 2`) fue
   emitido por el certificado **vigente** de la admin (`id = 1`), con
   `openssl_x509_verify`. → ✅ **Válida**.

Ambos resultados se muestran en verde. La BD **no cambia**.

### Paso 5 (giro) — María rota sus llaves

María regenera su llave y certificado. El certificado viejo (`id = 1`) se marca
`vigente = 0` y se crea uno nuevo (`id = 3`, nueva llave `Kp_admin2`):

```sql
UPDATE certificado SET vigente = 0 WHERE id = 1;

INSERT INTO certificado (id, tipo, emisor_id, usuario_id, certificado_pem, llave_publica_pem, huella, vigente)
VALUES (3, 'admin', 1, NULL, '<PEM Cert_admin2>', '<PEM Kp_admin2>', '<sha256>', 1);
```

Al revisar **la misma solicitud** (`id = 1`):

1. **Firma válida**: sigue ✅ (la firma de Juan es contra *su* certificado `id = 2`,
   que no cambió).
2. **Cadena de confianza**: ahora compara `id = 2` contra el admin **vigente**
   (`id = 3`, llave nueva). Como `id = 2` fue firmado con `Kp_admin` (vieja), la
   verificación **falla**. → ❌ **No emitido por el admin vigente**.

Resultado final: la solicitud vieja muestra **"firma válida" pero "certificado no
emitido por el administrador vigente"**. Exactamente lo que pide la guía PKI.

> La invalidación fue **automática y criptográfica**: no hubo que recorrer la
> tabla marcando certificados de usuario. Solo se cambió el ancla de confianza
> (`vigente`).

---

## 4. Explicación de cada tabla

### `administrador`

Representa a la **autoridad certificadora** (el admin). Solo identidad: **nunca**
su llave privada.

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | bigint (PK) | Identificador autoincremental |
| `nombre` | varchar(255) | Nombre del administrador |
| `organizacion` | varchar(255) | Área/unidad del titular (`organizationalUnitName` del DN) |
| `correo` | varchar(255) | Correo electrónico |
| `fecha` | timestamp | Fecha de creación (automática) |

Relaciones: **1:N** con `certificado` (por `certificado.emisor_id`).

### `usuario`

Representa al **titular** de un certificado firmado por el admin. Solo identidad:
**nunca** su llave privada.

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | bigint (PK) | Identificador autoincremental |
| `nombre` | varchar(255) | Nombre del usuario |
| `organizacion` | varchar(255) | Área/unidad del titular (`organizationalUnitName` del DN) |
| `correo` | varchar(255) | Correo electrónico |
| `fecha` | timestamp | Fecha de creación (automática) |

Relaciones: **1:N** con `certificado` (por `certificado.usuario_id`) y **1:N** con
`solicitud_empleo` (por `solicitud_empleo.usuario_id`).

> El usuario **no** tiene columna `certificado_id`: la relación vive en
> `certificado.usuario_id`. Así se conserva el **historial** de certificados del
> usuario (cada regeneración genera una fila nueva) sin una FK circular.

### `certificado`

Almacena **información pública** de todos los certificados: el del admin (ancla de
confianza) y el de cada usuario. Es la tabla central de la cadena de confianza.

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | bigint (PK) | Identificador autoincremental |
| `tipo` | enum(`admin`,`usuario`) | Si es el cert autofirmado del admin o el de un usuario |
| `emisor_id` | bigint (FK → `administrador`) | Quién lo emitió (siempre la admin) |
| `usuario_id` | bigint (FK → `usuario`, nullable) | Titular, solo si `tipo = 'usuario'` |
| `certificado_pem` | text | Certificado X.509 en PEM |
| `llave_publica_pem` | text | Llave pública en PEM |
| `huella` | varchar(128) | Huella (fingerprint) del certificado, en SHA-512 |
| `vigente` | bool | `1` = actual, `0` = invalidado por regeneración |
| `fecha` | timestamp | Fecha de emisión (automática) |

Relaciones: **N:1** con `administrador` (`emisor_id`), **N:1** con `usuario`
(`usuario_id`), **1:N** con `solicitud_empleo` (`certificado_id`).

Regla de `vigente`:

- Para `tipo = 'admin'`: identifica **cuál es el ancla de confianza actual**.
- Para `tipo = 'usuario'`: identifica **cuál es el certificado actual del usuario**.

### `solicitud_empleo`

Guarda la **evidencia de una solicitud firmada**: qué se firmó, la firma y el
certificado adjunto. Es lo que se verifica en la revisión.

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | bigint (PK) | Identificador autoincremental |
| `usuario_id` | bigint (FK → `usuario`) | Usuario que envió la solicitud |
| `datos` | json | Contenido del formulario (lo que se firmó) |
| `firma` | text | Firma de `datos`, en hexadecimal (SHA-512) |
| `certificado_id` | bigint (FK → `certificado`) | Certificado adjunto al firmar |
| `fecha` | timestamp | Fecha de envío (automática) |

Relaciones: **N:1** con `usuario` y **N:1** con `certificado`.

Por qué `datos` es JSON:

- Es el **contenido exacto que se firmó**: se guarda tal cual para poder
  re-verificarlo después.
- Es **flexible**: los campos del formulario pueden cambiar sin alterar el esquema.
- Es **estructurado**: el backend lo castea a array y la revisión puede mostrar
  cada campo.

### `solicitud_certificado`

Modela el **flujo por folio** (dos pasos): el usuario solicita su certificado, se
guarda su CSR como pendiente y recibe un **folio**; después el admin firma el CSR
y el certificado queda listo para descargar con ese folio.

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | bigint (PK) | Identificador autoincremental |
| `folio` | varchar(64) (UK) | Código público que recibe el usuario para reclamar su certificado |
| `nombre` | varchar(255) | Nombre del titular |
| `organizacion` | varchar(255) | Área/unidad del titular |
| `correo` | varchar(255) | Correo del titular |
| `csr_pem` | text | CSR con la llave pública y los datos del titular |
| `estado` | enum(`pendiente`,`firmado`) | `pendiente` hasta que el admin lo firma |
| `certificado_id` | bigint (FK → `certificado`, nullable) | Certificado generado al firmar |
| `fecha` | timestamp | Fecha de solicitud (automática) |

Relaciones: **0..1:1** con `certificado` (por `certificado_id`, que se llena al
firmar).

> Guarda solo el CSR (llave pública + datos), nunca una llave privada. La llave
> privada del usuario se genera y se devuelve en la solicitud (T2.1), se descarta
> del servidor; la del admin se carga temporalmente al firmar (T3.8) y también se
> descarta.

---

## 5. Resumen: ¿qué hace la BD en cada fase?

| Fase | Tablas escritas | Tablas leídas | ¿Persiste llave privada? |
|---|---|---|---|
| 1. Admin genera cert | `administrador`, `certificado` | — | No |
| 2. Usuario solicita cert (folio) | `solicitud_certificado` | `certificado` (admin vigente) | No |
| 3. Admin firma CSR | `certificado`, `solicitud_certificado` | `solicitud_certificado`, `certificado` (admin) | No |
| 4. Usuario descarga cert | — | `solicitud_certificado` (por folio) | No |
| 5. Firma solicitud | `solicitud_empleo` | — | No |
| 6. Revisión | — | `solicitud_empleo`, `certificado` | No |

La llave privada aparece solo **en memoria** durante una operación (firmar o
generar), y se descarta inmediatamente después. Nunca llega a la base de datos.
