---
name: gk-seguridad
description: Aplicar seguridad de paquete en gk-redes - OAuth, aislamiento por usuario, protección de tokens y secretos, rutas configurables y DOM seguro. Usar al tratar rutas, conexiones, tokens, credenciales o llamadas a Meta.
---

# Seguridad del paquete

Fuente: `.agents/documentacion/desarrollo/Auditoria/02-Seguridad-Paquete.md`. El paquete se integra en un anfitrión con su propio perímetro; aquí se garantiza que el paquete no lo debilite.

1. **Rutas:** se registran con `config('redes.route_prefix')` y `config('redes.middleware')`. Los defaults seguros (`web, auth, verified, estadoverificar, blockip, isnotclient`) no se reducen. Toda ruta nueva queda dentro del grupo; `{red}` se valida contra la lista blanca `['facebook', 'instagram']`.
2. **Aislamiento por usuario:** toda lectura/escritura pasa por `queryByUser()` y `currentUserId()` (`abort(403)` sin sesión). Nunca `SocialConnection::find($id)` directo con datos del request.
3. **Validación acotada:** prohibido `'exists:tabla,id'` sin scope. Usar `Rule::exists('social_connections', 'id')->where('user_id', ...)->whereNull('deleted_at')` y `Rule::unique(...)` acotada por `(user_id, red)`. Restringir `red` y los tipos de acción con `Rule::in`. Limitar asignación masiva a `$fillable`.
4. **OAuth 2.0:** Instagram genera `state` aleatorio, lo guarda en sesión y lo valida con `hash_equals` + `session()->pull()` (un solo uso). Redirects solo a `config('redes.oauth_redirect_home')`; nunca a URLs recibidas por query. Mensajes de error por código (`msg=`), sin eco de datos del proveedor.
5. **Tokens y secretos:** `user_access_token` en `$hidden`; no duplicar tokens dentro de `metadatos`; `desconectar()` limpia todos los tokens; jamás registrar tokens, `app_secret` ni `client_secret` en logs, excepciones o respuestas. Si se evalúa un cast `encrypted`, hacerlo con migración de datos: activarlo a ciegas rompe la lectura de filas ya guardadas.
6. **Llamadas a Meta:** siempre con `Http::timeout(...)`; no seguir URLs arbitrarias salvo `paging.next` devuelto por Meta; al descargar imágenes para convertir WebP→JPEG, acotar timeout y manejar fallos sin exponer rutas internas.
7. **Frontend:** `v-if`, nunca `v-show`; `v-if` no es control de acceso, la autorización es del servidor. No enviar al navegador datos sensibles innecesarios.
8. Registrar con `Log::info`/`Log::warning` los eventos OAuth relevantes sin datos sensibles.

Verificación: ver `gk-definition-of-done`. Un resultado limpio de verificaciones estáticas no sustituye pruebas de autorización y aislamiento en el anfitrión.
