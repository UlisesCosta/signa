# Diagrama EER — Signa

Modelo Entidad-Relación de la base de datos (solo las 4 tablas del dominio). El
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

    ADMINISTRADOR ||--o{ CERTIFICADO : "emite (emisor_id)"
    USUARIO ||--o{ CERTIFICADO : "posee (usuario_id)"
    USUARIO ||--o{ SOLICITUD_EMPLEO : "envia (usuario_id)"
    CERTIFICADO ||--o{ SOLICITUD_EMPLEO : "adjunta (certificado_id)"
```

## Relaciones

| Relación | Cardinalidad | Lectura |
|---|---|---|
| `administrador` → `certificado` | 1:N | Un administrador emite muchos certificados (incluido el propio, autofirmado). |
| `usuario` → `certificado` | 1:N | Un usuario posee varios certificados a lo largo del tiempo (regenerar deja el anterior como `vigente = 0`). |
| `usuario` → `solicitud_empleo` | 1:N | Un usuario envía muchas solicitudes. |
| `certificado` → `solicitud_empleo` | 1:N | Una solicitud adjunta un certificado (que puede quedar no vigente después). |

## Notas de diseño

- **`certificado.tipo`** distingue el certificado autofirmado del administrador
  (`admin`) del certificado firmado del usuario (`usuario`).
- **`certificado.emisor_id`** apunta a `administrador.id`: es la única autoridad
  certificadora. Para el certificado del admin, el emisor es él mismo
  (autofirmado).
- **`certificado.usuario_id`** solo se usa cuando `tipo = 'usuario'` y guarda el
  historial de certificados del usuario.
- **`certificado.vigente`** marca si el certificado sigue siendo válido. Al
  regenerar, el anterior se pone en `0`: las solicitudes viejas quedan ligadas a
  un certificado ya no emitido por el administrador vigente.
- **`solicitud_empleo.firma`** guarda solo la firma (nunca la llave privada con
  la que se produjo).
- **`solicitud_empleo.certificado_id`** conserva el certificado exacto que se
  adjuntó al firmar, para poder verificar la cadena de confianza después.
