# Changelog

Todos los cambios notables de este paquete se documentan en este archivo.

El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el proyecto
adhiere a [Versionado Semántico 2.0.0](https://semver.org/lang/es/).

## [Unreleased]

### Changed
- Rediseño visual y de UX adaptativo (tema claro por defecto y soporte automático a `.v-theme--dark`) del módulo de configuración: `index.vue` (barra resumen con KPIs, diálogo de confirmación al desconectar, validación previa en publicación de prueba y eliminación de literal `{}` en props), `public/ClientSocialConnections.vue` (tarjetas SaaS con estado, copia rápida de ID, última sincronización y vigencia de token), `admin/AdminSocialSettings.vue` (panel adaptativo, selector segmentado de red, emisión de eventos sin mutar props y tabla unificada con estado vacío) y `Crud/button.vue` + `Crud/crud.vue` (modal responsive en 3 secciones con secretos ocultos por defecto y validación visual de `me` para Facebook).

## [1.1.0] - 2026-12-29

Versión estable con integración de **Facebook** e **Instagram Business** (OAuth, publicación
y bandeja de mensajes), correcciones de seguridad/Vue y guías operativas del paquete.

### Added
- `AGENTS.md`, `.agents/` y `.github/copilot-instructions.md` adaptados al ciclo de vida del paquete.
- `src/Services/MetaGraphService.php`: configuración, versión de Graph API, timeouts y llamadas
  compartidas (listado de páginas, intercambio/renovación de tokens, `debug_token`).
- Opciones en `config/redes.php`: `route_prefix`, `middleware`, `oauth_redirect_home`,
  `http_timeout` y `facebook.graph_version`.
- Ruta `RedesSociales.diagnosticoToken` (`GET /diagnostico-token`) para el método ya existente.
- Bandeja y envío de mensajes de Instagram con *Instagram Login* (sin Página de Facebook).
- Validación de unicidad de `nombre_conexion` por usuario y red.
- Mensajes de error OAuth visibles en el frontend (`?oauth=error&msg=...`).
- `branch-alias` (`dev-main` → `1.1.x-dev`) en `composer.json`.

### Changed
- `composer.json` declara las dependencias que el paquete realmente usa
  (`illuminate/*`, `laravel/socialite`, `intervention/image-laravel`).
- Todas las llamadas HTTP a Meta tienen timeout y usan la versión de Graph API configurable.
- Las fotos de perfil de participantes se resuelven en paralelo y con caché (antes: N+1 secuencial).
- `ensureFreshMetaConnection` ya no bloquea conexiones cargadas manualmente sin fecha de expiración.

### Fixed
- `SQLSTATE[23000]` al reconectar una cuenta eliminada (SoftDeletes) o con el mismo nombre.
- `page_id` solicitado en el flujo OAuth de Facebook se conserva en sesión hasta el callback.
- Error silencioso al no obtener el token de página (ahora redirige con `msg=missing_page_token`).
- `diagnosticoToken` y bandeja de Instagram Login usaban credenciales/rutas inconsistentes.
- `desconectar` ahora también borra `user_access_token`.
- `waitForInstagramMediaReady` acepta el estado `PUBLISHED`.
- Condición de carrera en `mkdir` al convertir imágenes WebP a JPEG.
- `publicarPrueba` aceptaba `conexion_id` de otros usuarios en la validación.
- Valor `tiktok` residual en la validación de `red`.
- Frontend: prop `TablaOpciones` mal enlazada, CSS inválido en `ContactDetailsPanel`, mutación directa
  de props, texto ilegible en `InboxTopBar`, filtro doble de conversaciones, conversación activa
  inicial inexistente, pérdida de estado local al refrescar, tarjetas que mostraban conexiones
  inactivas como conectadas, y cierre del diálogo CRUD ante cualquier evento.

### Security
- `user_access_token` se oculta de las respuestas JSON del modelo.
- El `access_token` de la página ya no se duplica dentro de `metadatos.page`.

[Unreleased]: https://github.com/gkcode-ok/gk-redes/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/gkcode-ok/gk-redes/releases/tag/v1.1.0
