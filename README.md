# GK-Redes (`gkcode-ok/gk-redes`)

Paquete de integración de Redes Sociales (**Facebook** e **Instagram Business**) mediante OAuth 2.0 y Graph API para proyectos basados en **GK Nexora** (Laravel + Vue 3).

---

## 📋 Requisitos previos

El proyecto anfitrión (ej. `GK-Nexora` o `nexora-estudio`) debe contar con:
- PHP `^8.2`
- Laravel `^10.0 | ^11.0 | ^12.0`
- `laravel/socialite` (`^5.0`)
- `intervention/image-laravel` (`^1.5`)
- Clases base del ecosistema GK: `App\Http\Controllers\BaseController` y `App\Models\ModelGeneral`

---

## 🚀 1. Instalación por Composer

### A. Agregar el repositorio en `composer.json` del proyecto principal

En el `composer.json` de tu proyecto Laravel (por ejemplo `nexora`), agrega el repositorio VCS:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/gkcode-ok/gk-redes.git"
    }
]
```

*(Si estás probándolo localmente antes de subirlo a GitHub, puedes usar `"type": "path"` y `"url": "../gk-redes"`).*

### B. Instalar el paquete

Ejecuta en la terminal del proyecto principal:

```bash
composer require gkcode-ok/gk-redes:^1.1
```

> **Desarrollo:** mientras trabajas sobre la rama principal puedes usar `composer require gkcode-ok/gk-redes:dev-main`
> (equivale a `1.1.x-dev` gracias al `branch-alias` del paquete).

> **Nota:** Gracias al *Package Auto-Discovery* de Laravel, el proveedor `GKCode\Redes\RedesServiceProvider` se registrará automáticamente sin necesidad de agregarlo manualmente en `config/app.php`.

---

## 🗄️ 2. Migraciones de Base de Datos

El paquete carga automáticamente sus migraciones desde `database/migrations`:
1. `create_social_connections_table`
2. `add_oauth_fields_to_social_connections_table`
3. `add_user_access_token_to_social_connections_table`

Ejecuta las migraciones:

```bash
php artisan migrate
```

*(Opcional)* Si deseas publicar el archivo de configuración del paquete en tu proyecto:

```bash
php artisan vendor:publish --tag=redes-config
```

Opciones disponibles en `config/redes.php`:

| Clave | Variable `.env` | Default | Descripción |
| :--- | :--- | :--- | :--- |
| `route_prefix` | `REDES_ROUTE_PREFIX` | `/home/RedesSociales` | Prefijo de todas las rutas |
| `middleware` | — | `web, auth, verified, estadoverificar, blockip, isnotclient` | Middlewares de las rutas |
| `oauth_redirect_home` | `REDES_OAUTH_REDIRECT_HOME` | `/home` | Destino tras el flujo OAuth |
| `http_timeout` | `REDES_HTTP_TIMEOUT` | `15` | Timeout (s) de las llamadas a Meta |
| `facebook.graph_version` | `FACEBOOK_GRAPH_VERSION` | `v25.0` | Versión de Graph API (Facebook) |
| `instagram.graph_version` | `INSTAGRAM_GRAPH_VERSION` | `v25.0` | Versión de Graph API (Instagram) |

> Si el proyecto no define `services.facebook`, el paquete usa las credenciales de `config/redes.php` como respaldo.

---

## ⚙️ 3. Configuración de Servicios y Variables de Entorno (`.env`)

### A. Verificar `config/services.php`
Asegúrate de que en el archivo `config/services.php` del proyecto principal estén presentes los bloques `facebook` e `instagram`:

```php
'facebook' => [
    'client_id' => env('FACEBOOK_CLIENT_ID'),
    'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
    'redirect' => env('FACEBOOK_REDIRECT_URI') ?: rtrim((string) env('APP_URL'), '/') . '/home/RedesSociales/oauth/facebook/callback',
],

'instagram' => [
    'client_id' => env('INSTAGRAM_CLIENT_ID'),
    'client_secret' => env('INSTAGRAM_CLIENT_SECRET'),
    'redirect' => env('INSTAGRAM_REDIRECT_URI') ?: rtrim((string) env('APP_URL'), '/') . '/home/RedesSociales/oauth/instagram/callback',
    'graph_version' => env('INSTAGRAM_GRAPH_VERSION', 'v25.0'),
],
```

### B. Variables en `.env`
Agrega las credenciales de tus aplicaciones de Meta en el archivo `.env` del proyecto:

```dotenv
FACEBOOK_CLIENT_ID=tu_app_id_facebook
FACEBOOK_CLIENT_SECRET=tu_app_secret_facebook
FACEBOOK_REDIRECT_URI="${APP_URL}/home/RedesSociales/oauth/facebook/callback"

INSTAGRAM_CLIENT_ID=tu_app_id_instagram
INSTAGRAM_CLIENT_SECRET=tu_app_secret_instagram
INSTAGRAM_REDIRECT_URI="${APP_URL}/home/RedesSociales/oauth/instagram/callback"
INSTAGRAM_GRAPH_VERSION=v25.0
```

---

## 🖥️ 4. Configuración Frontend (Vite + Vue 3)

### A. Configurar el alias en `vite.config.js`
En el archivo `vite.config.js` del proyecto principal, agrega el alias `@Redes` dentro de `resolve.alias` (tanto en el bloque `build` como en el `else` de desarrollo):

```javascript
resolve: {
  alias: {
    "@Public": path.resolve(__dirname, "./public"),
    "@Components": path.resolve(__dirname, "./resources/js/components"),
    "@GKModule": path.resolve(__dirname, "./resources/js/gk-module"),

    // Paquetes externos de GK-Code
    "@Redes": path.resolve(
      __dirname,
      "./vendor/gkcode-ok/gk-redes/resources/js/components/RedesSociales"
    ),
  },
},
```

### B. Registrar los componentes en `resources/js/components/imports.js`
En el archivo `imports.js` del proyecto principal, importa los componentes desde el alias `@Redes`:

```javascript
/* Redes Sociales */
import RedesSociales from "@Redes/index.vue";
import PublicacionSocialMenu from "@Redes/public/PublicationSocialMenu.vue";

export default {
  // ... otros componentes
  RedesSociales,
  PublicacionSocialMenu,
};
```

---

## 🧹 5. Limpieza si migras desde una versión integrada en el proyecto

Si el proyecto donde lo estás instalando ya tenía una versión local anterior del módulo de Redes Sociales:
1. **Rutas**: Elimina o comenta `require __DIR__ . '/Redes/web.php';` en el `routes/web.php` del proyecto principal (el paquete ya registra todas las rutas bajo `/home/RedesSociales` automáticamente).
2. **Controladores y Modelos locales antiguos**: Puedes eliminar `app/Http/Controllers/Redes/` y `app/Models/Generic/Redes/SocialConnection.php` para evitar duplicidad.
3. **Limpiar cachés de Laravel**:
   ```bash
   php artisan optimize:clear
   ```
4. **Recompilar assets**:
   ```bash
   npm run build
   # o en desarrollo:
   npm run dev
   ```

---

## 🛣️ Endpoints incluidos automáticamente

Todas las rutas se registran bajo el prefijo `/home/RedesSociales` con los middlewares `['web', 'auth', 'verified', 'estadoverificar', 'blockip', 'isnotclient']`:

| Método | Ruta | Nombre de ruta | Descripción |
| :--- | :--- | :--- | :--- |
| `GET/POST/PUT/DELETE` | `/home/RedesSociales/data` | `RedesSociales.data.*` | CRUD de conexiones sociales |
| `GET` | `/home/RedesSociales/combo` | `RedesSociales.combo` | Listado de conexiones activas |
| `GET` | `/home/RedesSociales/oauth/{red}/redirect` | `RedesSociales.oauth.redirect` | Inicio del flujo OAuth (`facebook`, `instagram`) |
| `GET` | `/home/RedesSociales/oauth/{red}/callback` | `RedesSociales.oauth.callback` | Callback de autorización OAuth |
| `POST` | `/home/RedesSociales/publicar-prueba` | `RedesSociales.publicarPrueba` | Publicación en muros/feeds (imagen simple, carrusel o enlace) |
| `PUT` | `/home/RedesSociales/desconectar/{id}` | `RedesSociales.desconectar` | Desconexión y revocación local de credenciales |
| `GET` | `/home/RedesSociales/diagnostico-token` | `RedesSociales.diagnosticoToken` | Diagnóstico del token de una conexión (`?conexion_id=`) |
| `GET` | `/home/RedesSociales/instagram/messages` | `RedesSociales.instagram.messages` | Bandeja de entrada de Instagram |
| `POST` | `/home/RedesSociales/instagram/messages` | `RedesSociales.instagram.messages.send` | Enviar mensaje por Instagram |
| `GET` | `/home/RedesSociales/facebook/messages` | `RedesSociales.facebook.messages` | Bandeja de entrada de Facebook |
| `POST` | `/home/RedesSociales/facebook/messages` | `RedesSociales.facebook.messages.send` | Enviar mensaje por Facebook |

---

## 🏷️ Versionado y Releases (SemVer)

El paquete sigue [Versionado Semántico](https://semver.org/lang/es/) (`MAJOR.MINOR.PATCH`) y mantiene un
historial en [CHANGELOG.md](CHANGELOG.md). Composer obtiene las versiones desde los **tags de Git** del
repositorio (no se agrega `version` en `composer.json`).

Para publicar una versión (por ejemplo `1.1.0`):

```bash
git add -A
git commit -m "chore(release): publicar versión v1.1.0"
git tag -a v1.1.0 -m "Release v1.1.0"
git push origin main --tags
```

En el proyecto anfitrión:

```bash
composer update gkcode-ok/gk-redes      # dentro de ^1.1
composer require gkcode-ok/gk-redes:^1.2  # al subir de minor
```

| Cambio | Incremento |
| :--- | :--- |
| Correcciones compatibles | `PATCH` (1.0.0 → 1.0.1) |
| Funcionalidad nueva compatible | `MINOR` (1.0.0 → 1.1.0) |
| Cambios incompatibles (rutas, config, esquema) | `MAJOR` (1.0.0 → 2.0.0) |
