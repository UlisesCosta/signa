# Diagrama EER — Signa

Modelo Entidad-Relación de la base de datos (5 tablas del dominio). El
script SQL que lo implementa está en [`schema.sql`](schema.sql).

> **Regla del proyecto:** ninguna tabla almacena la llave privada. Solo se
> guardan certificados y llaves públicas (información pública).

```mermaid
erDiagram
    ADMINISTRADOR {
        bigint id PK
        string nombre
        string organizacion
        string correo
        datetime fecha
    }

    USUARIO {
        bigint id PK
        string nombre
        string organizacion
        string correo
        datetime fecha
    }

    CERTIFICADO {
        bigint id PK
        enum tipo "admin | usuario"
        bigint emisor_id FK
        bigint usuario_id FK "nullable"
        text certificado_pem
        text llave_publica_pem
        string huella
        bool vigente
        datetime fecha
    }

    SOLICITUD_EMPLEO {
        bigint id PK
        bigint usuario_id FK
        json datos
        text firma
        bigint certificado_id FK
        datetime fecha
    }

    SOLICITUD_CERTIFICADO {
        bigint id PK
        string folio UK
        string nombre
        string organizacion
        string correo
        text csr_pem
        enum estado "pendiente | firmado"
        bigint certificado_id FK "nullable"
        datetime fecha
    }

    ADMINISTRADOR ||--o{ CERTIFICADO : "emite (emisor_id)"
    USUARIO ||--o{ CERTIFICADO : "posee (usuario_id)"
    USUARIO ||--o{ SOLICITUD_EMPLEO : "envia (usuario_id)"
    CERTIFICADO ||--o{ SOLICITUD_EMPLEO : "adjunta (certificado_id)"
    SOLICITUD_CERTIFICADO |o--o| CERTIFICADO : "firma (certificado_id)"
```

## Relaciones

| Relación | Cardinalidad | Lectura |
|---|---|---|
| `administrador` → `certificado` | 1:N | Un administrador emite muchos certificados (incluido el propio, autofirmado). |
| `usuario` → `certificado` | 1:N | Un usuario posee varios certificados a lo largo del tiempo (regenerar deja el anterior como `vigente = 0`). |
| `usuario` → `solicitud_empleo` | 1:N | Un usuario envía muchas solicitudes. |
| `certificado` → `solicitud_empleo` | 1:N | Una solicitud adjunta un certificado (que puede quedar no vigente después). |
| `certificado` → `solicitud_certificado` | 1:0..1 | Al firmar una solicitud de certificado se genera el certificado correspondiente (`certificado_id`). |

## Notas de diseño

- **`certificado.huella`** es el fingerprint del certificado en SHA-512 (128
  caracteres hexadecimales). **`solicitud_empleo.firma`** guarda la firma en
  hexadecimal (SHA-512).
- **`certificado.tipo`** distingue el certificado autofirmado del administrador
  (`admin`) del certificado firmado del usuario (`usuario`).
- **`certificado.emisor_id`** apunta a `administrador.id`: es la única autoridad
  certificadora. Para el certificado del admin, el emisor es él mismo
  (autofirmado).
- **`certificado.usuario_id`** solo se usa cuando `tipo = 'usuario'` y guarda el
  historial de certificados del usuario.
- **`certificado.vigente`** identifica el certificado "actual" de cada entidad. Al
  regenerar (admin o usuario), el certificado anterior pasa a `0` y el nuevo queda
  en `1`.
- **`solicitud_empleo.firma`** guarda solo la firma (nunca la llave privada con
  la que se produjo).
- **`solicitud_empleo.certificado_id`** conserva el certificado exacto que se
  adjuntó al firmar, para poder verificar la cadena de confianza después.
- **`solicitud_certificado`** modela el flujo por folio (dos pasos): el usuario
  pide su certificado y recibe un `folio`; el CSR queda `pendiente` hasta que el
  admin lo firma (`firmado` + `certificado_id`). Solo guarda el CSR (llave
  pública + datos), nunca una llave privada.

## Rotación de llaves del administrador

Regenerar las llaves y el certificado del admin **invalida toda la cadena de
confianza** (ver la guía PKI). La invalidación tiene dos capas: la comparación
criptográfica falla contra la llave nueva, y además el sistema marca los
certificados de usuario como no vigentes para que ningún flujo los acepte.

1. La verificación de cadena compara siempre contra el certificado **vigente**
   del admin (`openssl_x509_verify`).
2. Al rotar, la llave pública nueva es distinta; los certificados de usuario
   firmados con la llave anterior ya no verifican contra la nueva.
3. `vigente = 0` en el certificado viejo del admin registra cuál es el ancla de
   confianza actual.

Son **dos capas distintas**, y conviene no confundirlas:

- **Criptografía:** una firma vieja sigue siendo matemáticamente válida para
  siempre; rotar la llave del admin no la rompe. Lo que falla es la comparación
  contra el ancla **actual**.
- **Estado:** que el ancla actual sea otra es un hecho administrativo, no
  criptográfico. El equivalente a una lista de revocación (CRL) en este proyecto
  es la columna `certificado.vigente`. Al rotar, `CertificadoAdminService`
  marca el certificado anterior del admin y **todos** los certificados de
  usuario vigentes (`UsuarioRepository::marcarCertificadosUsuarioNoVigentes`),
  porque toda la cadena depende de esa llave.

Por eso el chequeo criptográfico se complementa con el flag: la descarga de un
folio y la firma de una solicitud de empleo consultan ambos.
