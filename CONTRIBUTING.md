# Guía de contribución — Signa

## Ramas

- `main` es la rama protegida: **solo se toca vía pull request**. Nunca se hace `push` directo.
- Cada persona trabaja en su propia rama con el prefijo `feat/`, el nombre y una descripción corta.

| Integrante | Prefijo de rama | Ejemplo |
|---|---|---|
| Ulises | `feat/ulises-*` | `feat/ulises-repositorios` |
| Adrik | `feat/adrik-*` | `feat/adrik-llaves` |
| Alexis | `feat/alexis-*` | `feat/alexis-solicitudes` |
| Kode | `feat/kode-*` | `feat/kode-panel-admin` |
| Rafa | `feat/rafa-*` | `feat/rafa-revision` |

### Flujo

1. Actualiza `main`: `git checkout main && git pull`.
2. Crea tu rama: `git checkout -b feat/<nombre>-<descripcion>`.
3. Haz commits pequeños y descriptivos (uno por tarea o grupo corto, con el ID en el mensaje: `T3.1: repositorios`).
4. Sube tu rama y abre un pull request hacia `main`.
5. Otro integrante revisa y aprueba antes de hacer merge.

## Commits

- Mensajes en español, en imperativo y con el ID de la tarea al inicio (`T0.4: clases base de firma`).
- Un commit por tarea o grupo corto de tareas relacionadas.
- Sin atribución de coautoría por IA.

## Reglas que no se pueden romper (ver README.md)

- Nunca se almacena una llave privada (ni en BD, disco, logs, sesión o caché).
- POO real: herencia, getters/setters sobre propiedades privadas, una responsabilidad por clase.
- Frontend con `fetch` nativo (sin Axios).
- Errores de la API siempre con el formato `{ "ok": false, "codigo": "...", "mensaje": "..." }`.
