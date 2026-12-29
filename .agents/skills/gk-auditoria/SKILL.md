---
name: gk-auditoria
description: Verificar trazabilidad de operaciones y auditoría estática de seguridad del paquete gk-redes. Usar en escrituras, flujos OAuth, publicación y revisión de seguridad.
---

# Auditoría y trazabilidad

Fuentes: `.agents/documentacion/desarrollo/Auditoria/02-Seguridad-Paquete.md` y `Backend/02-Controladores.md`.

- `store`, `update` y `destroy` del `SocialConnectionController` dependen de la auditoría automática de `BaseController`. No envolver esas acciones en `try/catch` que oculte excepciones ni reemplazar su flujo. Escrituras fuera de ese flujo (OAuth, renovación de tokens, `desconectar`) deben dejar rastro con `ultimo_sync_at` y/o `Log`.
- Registrar con `Log::info` / `Log::warning` los eventos OAuth y los fallos de Graph API con datos mínimos (`red`, `user_id`, `http_status`, mensaje de error de Meta). **Nunca** registrar `access_token`, `user_access_token`, `refresh_token`, `app_secret`, `client_secret` ni códigos de autorización.
- Auditoría estática local (comprobar y registrar el resultado real):
  - Cero `v-show` en `resources/js/components/RedesSociales/`.
  - Cero `DB::beginTransaction`/`commit`/`rollBack` en `src/`.
  - Cero reglas `'exists:...'` sin scope de usuario.
  - Todo atributo sensible en `$hidden` y sin secretos en logs ni `metadatos`.
  - Todo `Http::` externo con `timeout`.
- Comparar con una línea base conocida si existe; no afirmar que un hallazgo es preexistente sin evidencia. Si quedan hallazgos, comunicarlos: no declarar el criterio cumplido.
- Al integrar una nueva versión en el anfitrión, recordar ejecutar allí `php artisan plexora:security-audit` (no existe en este repositorio). Esa auditoría no reemplaza las pruebas funcionales de autorización.
