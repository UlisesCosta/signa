# Tareas

Contexto del proyecto en [`README.md`](README.md). Cada tarea tiene ID, responsable, estado de dependencia y de qué depende.

## Instrucciones para el agente

- **Alcance actual:** avanza tus tareas según su estado y dependencias. Las secciones 1 a 6 ya están en desarrollo; no des una tarea por terminada si su verificación real sigue pendiente.
- Respeta las reglas del README, sobre todo: **nunca almacenar llaves privadas**, POO con herencia y getters/setters, frontend con `fetch` y errores con el formato unificado.
- Marca con `[x]` lo que completes y no toques tareas de otros responsables.
- Los métodos pendientes lanzan `BadMethodCallException` con un mensaje que indique quién los implementa.
- Dentro de la sección 0, respeta el orden que marca "Depende de".

## Cómo leer las dependencias

| Etiqueta | Significado |
|---|---|
| `LIBRE` | Puede empezar sin esperar a nadie (una vez terminada la sección 0). |
| `PARCIAL` | Puede avanzar hasta cierto punto con mocks o datos simulados; el resto espera a otra tarea. |
| `BLOQUEADA` | Necesita que otra persona termine una tarea concreta. |

## Calendario

| Fase | Fechas |
|---|---|
| 0. Esqueleto | 27–28 nov |
| 1. Desarrollo en paralelo | 28–30 nov |
| 2. Integración y pruebas | 1 dic |
| 3. Reporte y entrega | 2–3 dic |

## Mapa de dependencias

```
Sección 0 (Ulises): esqueleto ───────────────────────────────► desbloquea a todos
│
├── Adrik   T1.1 llaves ──► T1.2 cert admin ──► T1.3 cert usuario ──► T1.5 cadena
│              └──► T1.4 firmar/verificar ─────────────────────────────┘
│
├── Ulises  T3.1 repositorios (libre)
│              ├──► T3.2 estado admin
│              ├──► T3.3 generar cert admin    (necesita T1.2 de Adrik)
│              ├──► T3.5 listado + verificación (necesita T1.4 y T1.5 de Adrik)
│              └──► T3.6 solicitud_certificado ──► T3.7 listar ──► T3.8 firmar (necesita T1.2/T1.3)
│
├── Adrik   T2.1–T2.3 certificado de usuario por folio (completado; usó T3.6/T3.8 + T1.x)
├── Alexis  T4.x solicitudes       (necesita T1.4 de Adrik + T3.1 de Ulises)
│
├── Kode    T5.1 panel admin ─┐
├── Alexis  T5.2 / T5.3 ──────┼── avanzan con mocks; integran con T3.x / T2.x / T4.x
└── Rafa    T5.4 revisión ────┘

Todo ──► T7 integración y pruebas ──► T8 reporte y entrega
```

### Estado de bloqueos por persona

| Persona | Puede avanzar ya (sin esperar a nadie) | Se bloquea si falta |
|---|---|---|
| **Adrik** | T2.1-T2.3 (flujo por folio), T6.1/T6.2 y T8.1 | T2 y Docker completos; T8.1 es su parte del reporte |
| **Ulises** | T3.6-T3.8, T6.1-T6.3 y T8.2 | T3 y Docker completos; T8.2 espera T8.1 |
| **Alexis** | T4.1 (validaciones), T5.2.2 y T5.2.3 (folio y descarga) con mocks, T5.3 | T4.2/T4.3 ya tienen T1.4 y T3.1 disponibles; T5.2.4 ya puede integrar |
| **Kode** | Toda la UI de T5.1 con mocks | T5.1.5 y T5.1.6 ya pueden integrar con T3.2/T3.3/T3.7/T3.8 |
| **Rafa** | Toda la UI de T5.4 con mocks | T5.4.4 ya puede integrar con T3.5 |

Cuellos de botella: **Alexis** (T4.2/T4.3 y las integraciones T5.2.4/T5.3.4) y las integraciones de **Kode**/**Rafa**. El backend del flujo por folio (T2 + T3) y Docker (T6) ya están completos y probados.

---

## 0. Esqueleto · Ulises

Bloquea a todo el equipo. Cada tarea depende solo de otras de esta misma sección.

### 0.1 Repositorio
- [x] **T0.1** Crear repositorio Git público y la estructura de carpetas del monorepo · Depende de: nada
- [x] **T0.2** `.gitignore` (Laravel, Node, Docker, `.env`) y convención de ramas por persona (`feat/...`, PR hacia `main`) · Depende de: T0.1

### 0.2 Backend base
- [x] **T0.3** Crear proyecto Laravel en `backend/`, con `.env.example` y conexión a MySQL · Depende de: T0.1
- [x] **T0.4** Clases base en `app/Firma/`: `FirmaElectronica` (abstracta), `FirmaElectronicaAdmin`, `FirmaElectronicaUser` y `VerificadorCadena`, con propiedades privadas, getters/setters y firmas de métodos (pendientes lanzan `BadMethodCallException`) · Depende de: T0.3
- [x] **T0.5** Rutas en `routes/api.php` y controladores (`AdminController`, `UsuarioController`, `SolicitudController`) con respuestas simuladas según el contrato · Depende de: T0.3
- [x] **T0.6** Formato de errores unificado en el manejador de excepciones y CORS en `config/cors.php` · Depende de: T0.3

### 0.3 Base de datos
- [x] **T0.7** `database/schema.sql` (tablas, llaves y relaciones) y diagrama EER · Depende de: T0.1
- [x] **T0.8** Modelos Eloquent y repositorios vacíos (`AdminRepository`, `UsuarioRepository`, `SolicitudRepository`) · Depende de: T0.3 y T0.7

### 0.4 Frontend base
- [x] **T0.9** Proyecto Vue 3 + Vite en `frontend/` con Vue Router y las 4 áreas: administrador, usuario, solicitud de empleo y revisión · Depende de: T0.1
- [x] **T0.10** Layout, navegación y estilos globales · Depende de: T0.9
- [x] **T0.11** Componentes compartidos: alertas, spinner, modal de advertencia y utilería para disparar descargas de archivos · Depende de: T0.9
- [x] **T0.12** Cliente API con `fetch` en `services/api.js` (revisa `response.ok`, interpreta el formato de error) y mocks en `mocks/` · Depende de: T0.9 y T0.5 (formato del contrato)

### 0.5 Docker base
- [x] **T0.13** Dockerfiles y `docker-compose.yml` con `db` (carga `schema.sql`), `backend` y `frontend` · Depende de: T0.3, T0.7 y T0.9

### 0.6 Cierre de la fase
- [x] **T0.14** Subir todo a `main` y avisar al equipo · Depende de: T0.1 a T0.13

---

## 1. Núcleo criptográfico · Adrik

> Parámetros fijos (ver "Especificación criptográfica" en el README):
> RSA 2048, digest SHA-512, certificado con vigencia de 1825 días, firma de
> documentos en hexadecimal (SHA-512) y los campos del DN indicados en el README.

- [x] **T1.1** `generarLlaves()`: par de llaves RSA 2048 con OpenSSL (digest SHA-512) · `PARCIAL` · Depende de: T0.4 para integrarlo en la clase; puede empezar antes en un script suelto
- [x] **T1.2** `FirmaElectronicaAdmin::generarCertificado()`: certificado autofirmado (DN y vigencia de 1825 días según la guía) · `LIBRE` · Depende de: T1.1 (suya)
- [x] **T1.3** `FirmaElectronicaUser::generarCertificado($emisor)`: certificado firmado por el administrador · `LIBRE` · Depende de: T1.1 y T1.2 (suyas)
- [x] **T1.4** `firmar($datos)` y `verificar($datos, $firma)` con SHA-512; la firma se guarda en hexadecimal · `LIBRE` · Depende de: T1.1 (suya)
- [x] **T1.5** `VerificadorCadena`: 3 chequeos — (1) la raíz es válida contra sí misma, (2) el certificado fue firmado por el admin (`openssl_x509_verify`), (3) está dentro de su periodo de vigencia · `LIBRE` · Depende de: T1.2, T1.3 y T1.4 (suyas)
- [x] **T1.6** Probar el núcleo con un script, sin BD ni API · `LIBRE` · Depende de: T1.5

> Para el flujo por folio (dos pasos), el núcleo **ya quedó desacoplado** (lo hizo
> Ulises en T3.8, no hace falta rehacerlo): `crearCsr()` (llaves + datos del
> titular) y `firmarCsr()` (firma con la llave privada del emisor), con
> `emitirCertificado()` componiéndolos. La creación se usa en T2.1 (usuario) y la
> firma en T3.8 (admin, vía `FirmaElectronicaAdmin::firmarCsrUsuario()`).

Hito: T1.1, T1.2 y T1.4 en versión básica el **29 nov**. Desbloquean a Ulises (T3.3, T3.5) y a Alexis (T4.2).

## 2. Certificado de usuario (flujo por folio) · Adrik

> **Flujo decidido (28 nov):** en dos pasos, con **folio**. El usuario solicita el
> certificado y recibe un folio; después descarga el certificado firmado con ese
> folio (+ nombre/correo como verificación extra). La firma la hace el admin por
> separado (sección 3), cargando su llave privada temporalmente (nunca se almacena).

- [x] **T2.1** `POST /api/usuarios/certificado/solicitud`: validar datos del usuario, generar su par de llaves + CSR, guardar la solicitud como pendiente (tabla `solicitud_certificado`) y devolver el **folio** + las **dos llaves** del usuario (privada y pública) para descarga (se descartan del servidor) · `LIBRE` · Depende de: T1.1 y T1.3 (suyas), T3.6 (**Ulises**: tabla y repositorio). Si no existe certificado de administrador vigente, responde `SIN_CERT_ADMIN` (400) sin generar llaves ni guardar la solicitud.
- [x] **T2.2** `GET /api/usuarios/certificado/descargar`: recibir folio + nombre/correo, validar que coincidan, devolver el certificado firmado si ya está listo (error claro si sigue pendiente) y **caducar el folio** tras la descarga (no se puede volver a descargar con el mismo folio) · `LIBRE` · Depende de: T2.1 y T3.8 (**Ulises**: firma)
- [x] **T2.3** Probar el flujo completo: solicitar → folio → firmar (admin) → descargar → folio caducado · `LIBRE` · Depende de: T2.1, T2.2 y T3.8

> Implementado por Adrik en `7c4bf6b`. El contrato anterior de un solo paso (`POST /api/usuarios/certificado`) quedó obsoleto y su ruta fue eliminada.
>
> Verificación: `php artisan test` → 76 tests, 422 assertions. `UsuarioCertificadoEndpointTest` (12 tests) cubre solicitud, validaciones, folio único, pendiente 409, folio inválido 404, flujo completo con firma y descarga, folio caducado 410 (T7.8), intento fallido que no quema el folio, comparación flexible y el edge case sin certificado de administrador (`SIN_CERT_ADMIN`, 400, sin generar llaves ni guardar la solicitud).

## 3. Endpoints de administrador y revisión · Ulises

- [x] **T3.1** Capa de datos: implementar los repositorios · `LIBRE` · Depende de: T0.8 (suya)
- [x] **T3.2** `GET /api/admin/estado` · `LIBRE` · Depende de: T3.1 (suya)
- [x] **T3.3** `POST /api/admin/certificado`: generar o regenerar, guardar solo el certificado y devolver los 3 archivos · `LIBRE` · Depende de: T3.1 y T1.2 (**Adrik**)
- [x] **T3.4** Regeneración: marcar el certificado anterior como no vigente · `LIBRE` · Depende de: T3.3 (suya)
- [x] **T3.5** `GET /api/solicitudes` con las dos verificaciones por solicitud · `LIBRE` · Depende de: T3.1, T1.4 y T1.5 (**Adrik**)
- [x] **T3.6** Tabla `solicitud_certificado` (migración) + modelo + `SolicitudCertificadoRepository` (folio, datos del usuario, CSR, estado `pendiente`/`firmado`, certificado_id) · `LIBRE` · Depende de: T3.1 (suya)
- [x] **T3.7** `GET /api/admin/solicitudes-certificado`: listar solicitudes de certificado pendientes · `LIBRE` · Depende de: T3.6 (suya)
- [x] **T3.8** `POST /api/admin/solicitudes-certificado/{id}/firmar`: recibir la llave privada del admin (archivo, nunca se guarda), firmar el CSR y guardar el certificado; descartar la llave al terminar · `LIBRE` · Depende de: T3.6 (suya), T1.2 y T1.3 (**Adrik**)

> Verificación: `php artisan test` → 88 tests, 521 assertions. Cobertura añadida para CSR (crear, firmar y extraer llave pública), repositorio por folio y endpoints T3.7/T3.8. Un CSR ilegible ahora responde `ERROR_CRIPTO` (500) con el formato unificado; antes caía en el 500 genérico de Laravel. La revisión usa `TextoCanonico::serializar()` para reconstruir el texto firmado; la firma de una solicitud de empleo usa esa misma función.
>
> **Rotación del certificado de administrador:** además de marcar el certificado anterior como no vigente, se invalidan todos los certificados de usuario emitidos (`UsuarioRepository::marcarCertificadosUsuarioNoVigentes`). Cubierto por `RotacionCertificadoAdminTest`.

## 4. Endpoint de solicitudes · Alexis

- [x] **T4.1** `POST /api/solicitudes`: validar datos y archivos (llave privada y certificado) · `LIBRE` · Depende de: T0.5 (la ruta existe)
- [x] **T4.2** Leer la llave desde el request (nunca `store()`), firmar la solicitud y descartar la llave · `LIBRE` · Depende de: T1.4 (**Adrik**: `firmar()`) · Implementado por Ulises en `SolicitudEmpleoService`
- [x] **T4.3** Guardar solicitud, firma y certificado del usuario · `BLOQUEADA` · Depende de: T3.1 (**Ulises**: `SolicitudRepository`) y T4.2 (suya) · Implementado por Ulises en `SolicitudEmpleoService`

> Verificación: `php artisan test` → 88 tests, 521 assertions.
> `POST /api/solicitudes` ya no es un esqueleto: lee los archivos en memoria, comprueba
> que el certificado sea legible, que el sistema lo haya emitido, que siga **vigente**
> y que encadene con el certificado de administrador **vigente**; después firma el
> texto canónico con la llave del usuario y guarda datos, firma y certificado.
> Códigos nuevos: `CERTIFICADO_INVALIDO` (400), `CERTIFICADO_NO_EMITIDO_POR_ADMIN` (422),
> `CERTIFICADO_NO_VIGENTE` (422) y `LLAVE_INVALIDA` (422). `SolicitudEmpleoEndpointTest`
> comprueba que la llave privada no quede en la fila guardada ni en la respuesta;
> queda para T7.6 la revisión manual de logs y disco.

## 5. Frontend por secciones

Todas las pantallas avanzan con mocks desde que exista el frontend base (T0.9 a T0.12). La última tarea de cada bloque es la integración con la ruta real.

### 5.1 Panel de administrador · Kode
- [ ] **T5.1.1** Formulario (nombre, organización, correo) · `LIBRE` · Depende de: T0.12
- [ ] **T5.1.2** Estado actual (si ya existe certificado) · `LIBRE` (con mocks) · Depende de: T0.12
- [ ] **T5.1.3** Modal de advertencia al regenerar: invalida todos los certificados de usuario emitidos · `LIBRE` · Depende de: T0.11
- [ ] **T5.1.4** Descarga automática de los 3 archivos y mensajes de error entendibles · `LIBRE` · Depende de: T0.11 y T0.12
- [ ] **T5.1.5** Integrar con la API real · `LIBRE` · Depende de: T3.2 y T3.3 (**Ulises**)
- [ ] **T5.1.6** Sección "Firmar solicitudes de certificado": listar las pendientes y, por cada una, subir la llave privada del admin para firmar (la llave nunca se guarda) · `LIBRE` · Depende de: T3.7 y T3.8 (**Ulises**)

### 5.2 Panel de usuario · Alexis

> Flujo por **folio**: el usuario solicita el certificado (recibe folio + descarga
> su llave privada) y, en otra sección, descarga el certificado firmado con ese
> folio + nombre/correo.

- [x] **T5.2.1** Formulario con los datos del usuario · `LIBRE` · Depende de: T0.12 · Reutiliza: el formulario y la validación de esta tarea se usan tal cual en T5.2.2
- [x] **T5.2.2** Al enviar la solicitud: mostrar el **folio** (copiar/guardar) y descargar las **dos llaves** del usuario (privada y pública) · `LIBRE` · Depende de: T0.11 y T0.12 · Verificado con mocks
- [x] **T5.2.3** Sección "Descargar certificado": ingresar folio + nombre/correo y descargar el certificado firmado (mensaje claro si sigue pendiente o el folio ya fue usado) · `LIBRE` (con mocks) · Depende de: T0.11 y T0.12 · Vista: `/usuario/estado` · Verificado con mocks (zona usuario) · El certificado se descarga solo, como `usuario_certificado.crt`
- [x] **T5.2.4** Integrar con la API real · `LIBRE` · Depende de: T2.1 y T2.2 (**Adrik**) · Probado contra el backend real

### 5.3 Solicitud de empleo · Alexis
- [x] **T5.3.1** Formulario sencillo de solicitud de empleo · `LIBRE` · Depende de: T0.12
- [x] **T5.3.2** Carga de la llave privada y del certificado · `LIBRE` · Depende de: T0.12
- [x] **T5.3.3** Indicador de progreso y confirmación de envío · `LIBRE` · Depende de: T0.11
- [ ] **T5.3.4** Integrar con la API real · `BLOQUEADA` · Depende de: T4.1 a T4.3 (suyas, que a su vez esperan a **Adrik** y **Ulises**) · Nota: el cuello son T4.2/T4.3, no la UI

### 5.4 Revisión de solicitudes · Rafa
- [x] **T5.4.1** Tabla con el listado de solicitudes · `LIBRE` (con mocks) · Depende de: T0.12
- [x] **T5.4.2** Dos indicadores independientes por solicitud: firma válida y certificado emitido por el administrador · `LIBRE` · Depende de: T0.11
- [x] **T5.4.3** Textos claros para cada resultado (válido, inválido, certificado no emitido por el admin) · `LIBRE` · Depende de: T5.4.2
- [x] **T5.4.4** Integrar con la API real · `LIBRE` · Depende de: T3.5 (**Ulises**)

## 6. Docker · Adrik + Ulises

- [x] **T6.1** Dockerfile del backend (PHP-FPM + Nginx con Laravel, `composer install`, `APP_KEY`) · `LIBRE` · Depende de: T0.13 (base de Ulises) · Configurado por Alexis
- [x] **T6.2** Dockerfile del frontend (build de Vue servido por Nginx) · `LIBRE` · Depende de: T0.13 · Configurado por Alexis
- [x] **T6.3** `docker-compose up` levanta todo desde cero, con `schema.sql` cargado en `db` · `PARCIAL` · Depende de: T6.1, T6.2 y T0.7; la prueba final espera que el backend funcione (secciones 1 a 4) · Probado por Alexis

---

## 7. Integración y pruebas · todo el equipo · 1 dic

Depende de: secciones 1 a 6 terminadas.

- [ ] **T7.1** Cada frontend se conecta a su ruta real (quitar mocks) · Depende de: T5.1.5, T5.1.6, T5.2.4, T5.3.4 y T5.4.4
- [ ] **T7.2** Flujo completo por folio: usuario solicita (folio) → admin firma → usuario descarga el cert → firma solicitud → revisión con ambas verificaciones en verde
- [ ] **T7.3** Firmar una solicitud de certificado sin certificado de admin: falla con mensaje claro
- [ ] **T7.4** Regenerar certificado de admin: las solicitudes guardadas antes de la rotación siguen en el listado y muestran `cadena_valida: false` (cubierto por `SolicitudesIndexTest`)
- [ ] **T7.5** Datos alterados: la revisión muestra `firma_valida: false`. Un certificado que no emitió este sistema se rechaza al enviar con `CERTIFICADO_NO_EMITIDO_POR_ADMIN`, y uno emitido con una llave de admin ya rotada también se rechaza con `CERTIFICADO_NO_VIGENTE` (cubierto por `SolicitudEmpleoEndpointTest`)
- [ ] **T7.6** Verificar que ninguna llave privada queda en BD, logs ni disco
- [ ] **T7.7** `docker-compose up` desde cero
- [x] **T7.8** Folio caducado: no se puede volver a descargar el certificado con el mismo folio — cubierto por el flujo completo de T2.3 en `UsuarioCertificadoEndpointTest`

## 8. Reporte y entrega · 2–3 dic

| Parte del reporte | Responsable |
|---|---|
| Diagrama EER, script SQL y diseño de clases | Ulises |
| Lógica del sistema, llaves privadas vs. certificados, cadena de confianza | Adrik |
| Panel de usuario, solicitud de empleo y decisiones de UX | Alexis |
| Panel de administrador y manejo de errores | Kode |
| Revisión de solicitudes y pruebas realizadas | Rafa |
| Docker y despliegue | Adrik y Ulises |

- [ ] **T8.1** Cada integrante redacta su parte del reporte · `LIBRE` · puede ir escribiéndola desde la Fase 1, y completarla tras T7
- [ ] **T8.2** Ulises integra el PDF con el **enlace al repositorio dentro del documento**, el EER y el script SQL · Depende de: T8.1 y T0.7
- [ ] **T8.3** Revisión cruzada de código (POO: herencia, getters/setters, sin duplicación) · Depende de: T7
- [ ] **T8.4** Entrega en Teams (el 9 de dic queda de margen) · Depende de: T8.2 y T8.3

---

## 9. Pendientes de la revisión del docente · Ulises

- [x] **T9.1** Administrador único **sin** historial: decisión del equipo (30 nov) — se sobrescribe la fila de `administrador` en cada regeneración y no se guardan versiones anteriores de sus datos. Es el comportamiento actual (`AdminRepository::actualizarAdministrador`); los certificados emitidos conservan su PEM, su fecha y su `emisor_id`, así que no se rompe nada de lo ya emitido. · Cerrada por decisión.
- [x] **T9.2** Invalidar los certificados de usuario al rotar la llave del administrador · `RotacionCertificadoAdminTest`
- [x] **T9.3** Firmar y guardar de verdad las solicitudes de empleo, validando la cadena de confianza al enviar · `SolicitudEmpleoEndpointTest`
- [x] **T9.6a** La descarga de un folio cuyo certificado quedó no vigente por una rotación ya no entrega el archivo: responde `CERTIFICADO_NO_VIGENTE` (409) y **no consume el folio** · `RotacionCertificadoAdminTest`
- [x] **T9.6b** El admin puede volver a firmar un folio en estado `firmado` cuyo certificado quedó no vigente y que el usuario nunca descargó: aparece otra vez en "Certificados por firmar" con la etiqueta *Requiere re-firma*, y al firmarlo se crea un certificado nuevo y vigente sin que el usuario empiece de nuevo. Un folio vigente o ya descargado sigue respondiendo `SOLICITUD_YA_FIRMADA` · `ReFirmaCertificadoTest`
- [x] **T9.4** Entregar el certificado de usuario en `.crt` y descargarlo automáticamente al validar el folio (frontend) · `EstadoCertificadoView.vue` (`usuario_certificado.crt`, `application/x-x509-ca-cert`)
- [x] **T9.5** Mapear los códigos nuevos de `POST /api/solicitudes` a mensajes con siguiente paso en el formulario de solicitud de empleo · `SolicitudEmpleoView.vue`

> Rama del frontend: `feat/ulises-certificado-crt`, fusionada en `feat/ulises-backend` (`6ca65fc`).
> Verificación: `npm run build` en `frontend/` sin errores.
