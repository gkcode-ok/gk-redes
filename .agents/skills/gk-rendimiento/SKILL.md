---
name: gk-rendimiento
description: Medir y mejorar el rendimiento de las integraciones con Meta en gk-redes - llamadas HTTP, caché, paginación, renovación de tokens y polling del inbox. Usar en listados, bandeja de mensajes, publicación y cambios de rendimiento.
---

# Rendimiento del paquete

Fuentes: `AGENTS.md` y `.agents/documentacion/desarrollo/Backend/04-Services.md`.

- **Toda llamada externa lleva timeout** (`Http::timeout($this->meta()->httpTimeout())`; valor en `redes.http_timeout`). Una llamada sin timeout puede colgar el worker.
- **Evitar N+1 de llamadas a Meta:** resolver datos por participante con `Http::pool()` en lotes (25) y `Cache` con TTL acotado (6 h en acierto, minutos en fallo), como en `enrichParticipantsWithProfilePic`.
- **Paginación de Meta:** seguir `paging.next` con `limit=100` (`MetaGraphService::fetchAllFacebookPages`); no asumir una sola página de resultados.
- **Tokens:** no renovar en cada request. Renovar solo si `token_expires_at` está a ≤ 10 días; sin fecha de expiración, como máximo una vez al día (`ultimo_sync_at`).
- **Eloquent:** acotar siempre por `user_id`, `red` y `estado`; seleccionar solo columnas necesarias en `combo()`; sin consultas dentro de bucles.
- **Publicación:** el sondeo del estado de contenedores de Instagram es acotado (10 intentos × 0,5 s); no ampliarlo sin medir. Conversiones de imagen se cachean por `sha1(url)`.
- **Procesos largos:** si una operación puede superar ~10 s, no agrandar el polling síncrono: avisar al responsable para delegarla a un Job en el anfitrión.
- **Frontend:** pausar el auto-refresh del inbox con la pestaña oculta o inactiva; limpiar `setInterval` y listeners en `onUnmounted`; no refrescar mientras hay una petición en curso.
- Medir con datos representativos, comparar antes y después y comunicar limitaciones. No eliminar validaciones ni aislamiento para ganar tiempo.
