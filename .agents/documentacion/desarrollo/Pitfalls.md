# Trampas técnicas conocidas

Errores sutiles ya diagnosticados en `gk-redes`. Consultar antes de depurar un problema parecido. Cada entrada tiene síntoma, causa raíz y solución. Al resolver una trampa nueva, agregarla aquí con el mismo formato.

---

## 1. `SQLSTATE[23000]` al reconectar una cuenta

- **Síntoma:** el callback OAuth falla con violación de índice único al reconectar.
- **Causa:** `social_connections` tiene `SoftDeletes` y el índice único `(user_id, red, nombre_conexion)` incluye filas con `deleted_at`. `updateOrCreate` no ve las filas eliminadas y vuelve a insertar el mismo nombre; además una página renombrada genera otra fila.
- **Solución:** `upsertConnection()` busca con `withTrashed()` por `identificador` o `nombre_conexion`, restaura si está eliminada y actualiza.

## 2. `config/redes.php` vs `config/services.php`

- **Síntoma:** `Socialite::driver('facebook')` no encuentra credenciales aunque `config/redes.php` las tiene.
- **Causa:** Socialite lee `services.facebook`, no `redes.facebook`.
- **Solución:** `RedesServiceProvider::boot()` copia `redes.facebook` a `services.facebook` solo si este no define `client_id`; `MetaGraphService` lee ambos orígenes.

## 3. Conexión cargada a mano que "necesita nueva autorización"

- **Síntoma:** una conexión creada por el CRUD con `access_token` válido devuelve error de reautorización.
- **Causa:** la renovación exigía `user_access_token` y fecha de expiración.
- **Solución:** `ensureFreshMetaConnection` solo renueva si `token_expires_at` está a ≤ 10 días; sin fecha y sin token de usuario, el token se usa tal cual.

## 4. Dos modos de Instagram, dos hosts

- **Síntoma:** la bandeja o el envío de Instagram falla con "PAGE_ID" o con errores de token.
- **Causa:** Instagram vinculado a una Página usa `graph.facebook.com/{version}/{pageId}` con Page Access Token; Instagram Login usa `graph.instagram.com/{version}/me` con el token de Instagram (`oauth_provider = 'instagram'`).
- **Solución:** decidir el host por `oauth_provider` y por la presencia de `metadatos.page.id`; usar `MetaGraphService::facebookGraphBase()` / `instagramGraphBase()`.

## 5. Publicación en Instagram: WebP y carruseles

- **Síntoma:** Instagram rechaza la imagen o el carrusel no se publica.
- **Causa:** Instagram no acepta WebP; los contenedores se procesan de forma asíncrona.
- **Solución:** convertir a JPEG (`prepareInstagramImageUrls`) y esperar `FINISHED`/`PUBLISHED` en cada hijo y en el padre antes de `media_publish`.

## 6. Slots `cabecera` y `main` ocultan la tabla

- **Síntoma:** se ven los filtros pero desaparecen título, tabla y paginación.
- **Causa:** `ContenedorIndex` del anfitrión envuelve contenido por defecto en esos slots; llenarlos lo reemplaza.
- **Solución:** declarar `#cabecera` y `#main` vacíos y usar `#Tabla`, `#Filtro`, etc.

## 7. Estilos `scoped` no alcanzan overlays de Vuetify

- **Síntoma:** clases de `<style scoped>` sin efecto en `v-select`, `v-autocomplete` o `v-menu`.
- **Causa:** Vuetify 3 teletransporta los desplegables a `.v-overlay-container`.
- **Solución:** estilizar desde slots `#item`/`#selection` o con selectores de overlay.

## 8. Props con nombre inconsistente y literales en el template

- **Síntoma:** una prop llega `undefined` o un formulario se vacía al re-renderizar.
- **Causa:** `:tabla-opciones` no enlaza con una prop declarada `TablaOpciones` (usar camelCase `tablaOpciones`); un literal `:conexion="{}"` crea una referencia nueva en cada render y dispara el `watch`.
- **Solución:** props en camelCase y constantes estáticas en `<script setup>`.

## 9. Romper el contrato con el anfitrión

- **Síntoma:** errores de arranque o de resolución de dependencias tras actualizar el paquete.
- **Causa:** sobreescribir `__construct()` de `BaseController` o agregar `"version"` en `composer.json`.
- **Solución:** resolver dependencias con `app()`; dejar que los tags de Git definan la versión y usar `branch-alias` para `dev-main`.

## 10. `$variable` de PHP se interpola en PowerShell

- **Síntoma:** `php artisan tinker --execute="$x = ..."` (desde el anfitrión) falla con `syntax error`.
- **Causa:** PowerShell interpola `$x` entre comillas dobles.
- **Solución:** enviar el script por stdin con un here-string de comillas simples:

```powershell
@'
<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
// código PHP sin interpolación de PowerShell
'@ | php
```

---

Al resolver una trampa nueva, agregarla aquí.
