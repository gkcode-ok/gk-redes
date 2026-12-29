---
name: gk-diagnostico
description: Diagnosticar y corregir errores de gk-redes - OAuth de Facebook e Instagram, Graph API, tokens, SQLSTATE por reconexión y fallos de componentes Vue. Usar ante un reporte de error o comportamiento inesperado.
---

# Diagnóstico y depuración

Fuentes: `.agents/documentacion/desarrollo/Pitfalls.md`, `Backend/02-Controladores.md`, `Frontend/01-Index.md`.

Reproducir el síntoma y ubicar la capa antes de cambiar código. No parchar sin causa raíz.

## 1. Errores OAuth (`/home?oauth=error&red=&msg=`)

| `msg` | Causa probable |
| :--- | :--- |
| `missing_code` | Callback sin `code` (autorización cancelada o redirect URI incorrecta) |
| `invalid_state` | Sesión perdida o `state` reutilizado (Instagram) |
| `authorization_denied` | El usuario canceló en Instagram |
| `token_exchange` | Credenciales/redirect URI que no coinciden con la app de Meta |
| `no_pages` | La cuenta no administra páginas o faltan permisos |
| `missing_page_token` | La página no devolvió `access_token` |
| `missing_instagram_config` | Faltan `INSTAGRAM_CLIENT_ID/SECRET` |
| `profile_lookup` | `graph.instagram.com/{version}/me` rechazó el token |

Usar `GET {prefijo}/diagnostico-token?conexion_id=` para validar un token guardado.

## 2. Graph API

- Código `3` en conversaciones: la app no tiene capability de mensajería (App Review / Advanced Access).
- Distinguir los dos modos de Instagram: vinculado a Página (`graph.facebook.com/{version}/{pageId}`, Page Access Token) e Instagram Login (`graph.instagram.com/{version}/me`, token de Instagram).
- Conexiones cargadas a mano sin `token_expires_at` ni `user_access_token` se usan tal cual; con fecha de expiración se renuevan 10 días antes.
- Imágenes WebP se convierten a JPEG; en carruseles, cada hijo y el padre deben estar `FINISHED`/`PUBLISHED` antes de `media_publish`.
- Timeouts: revisar `redes.http_timeout`.

## 3. Base de datos

- `SQLSTATE[23000]` al reconectar: el índice único `(user_id, red, nombre_conexion)` incluye filas con `deleted_at`; `upsertConnection` debe usar `withTrashed()` y restaurar.
- Listado vacío: revisar `user_id` de la sesión y los filtros `red`/`estado`.

## 4. Frontend

- Pantalla en blanco o import fallido: el anfitrión no definió el alias `@Redes` en Vite.
- Se ven filtros pero no la tabla: no llenar los slots `#cabecera`/`#main` de `ContenedorIndex`.
- Props con nombre incorrecto (`tablaOpciones` vs `TablaOpciones`) no llegan al hijo.
- Estilos que no aplican en `v-select`/`v-menu`: overlays fuera de `scoped`.
- Formulario modal que se vacía: literal `{}` en el template.

## 5. Reproducir desde el anfitrión sin ensuciar la base

En PowerShell no pasar PHP con `$` entre comillas dobles a `artisan tinker --execute`; enviar por stdin con here-string de comillas simples y `DB::beginTransaction()` + `DB::rollBack()` en `finally` (solo en el script de diagnóstico, nunca en el paquete).

## 6. Corregir y verificar

Corregir respetando `AGENTS.md`, agregar una prueba que falle sin la corrección cuando sea viable (en el anfitrión con `Http::fake()`), ejecutar el quality gate de `gk-definition-of-done` y registrar la trampa nueva en `Pitfalls.md`.
