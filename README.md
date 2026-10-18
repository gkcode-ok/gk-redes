# GK-Redes (`gkcode-ok/gk-redes`)

Paquete de integración de Redes Sociales (**Facebook**, **Instagram Business** y **LinkedIn**) mediante OAuth 2.0 y Graph API para proyectos basados en **GK Nexora** (Laravel + Vue 3).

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
composer require gkcode-ok/gk-redes:dev-main
```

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

---

## ⚙️ 3. Configuración de Servicios y Variables de Entorno (`.env`)

### A. Verificar `config/services.php`
Asegúrate de que en el archivo `config/services.php` del proyecto principal estén presentes los bloques `facebook`, `instagram` y `linkedin-openid`:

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

'linkedin-openid' => [
    'client_id' => env('LINKEDIN_CLIENT_ID'),
    'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
    'redirect' => env('LINKEDIN_REDIRECT_URI') ?: rtrim((string) env('APP_URL'), '/') . '/home/RedesSociales/oauth/linkedin/callback',
    'version' => env('LINKEDIN_VERSION', '202601'),
],
```

### B. Variables en `.env`
Agrega las credenciales de tus aplicaciones de Meta y LinkedIn en el archivo `.env` del proyecto:

```dotenv
FACEBOOK_CLIENT_ID=tu_app_id_facebook
FACEBOOK_CLIENT_SECRET=tu_app_secret_facebook
FACEBOOK_REDIRECT_URI="${APP_URL}/home/RedesSociales/oauth/facebook/callback"

INSTAGRAM_CLIENT_ID=tu_app_id_instagram
INSTAGRAM_CLIENT_SECRET=tu_app_secret_instagram
INSTAGRAM_REDIRECT_URI="${APP_URL}/home/RedesSociales/oauth/instagram/callback"
INSTAGRAM_GRAPH_VERSION=v25.0

LINKEDIN_CLIENT_ID=tu_client_id_linkedin
LINKEDIN_CLIENT_SECRET=tu_client_secret_linkedin
LINKEDIN_REDIRECT_URI="${APP_URL}/home/RedesSociales/oauth/linkedin/callback"
LINKEDIN_VERSION=202601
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
| `GET` | `/home/RedesSociales/oauth/{red}/redirect` | `RedesSociales.oauth.redirect` | Inicio del flujo OAuth (`facebook`, `instagram`, `linkedin`) |
| `GET` | `/home/RedesSociales/oauth/{red}/callback` | `RedesSociales.oauth.callback` | Callback de autorización OAuth |
| `POST` | `/home/RedesSociales/publicar-prueba` | `RedesSociales.publicarPrueba` | Publicación en muros/feeds (imagen simple, carrusel o enlace) |
| `PUT` | `/home/RedesSociales/desconectar/{id}` | `RedesSociales.desconectar` | Desconexión y revocación local de credenciales |
| `GET` | `/home/RedesSociales/instagram/messages` | `RedesSociales.instagram.messages` | Bandeja de entrada de Instagram |
| `POST` | `/home/RedesSociales/instagram/messages` | `RedesSociales.instagram.messages.send` | Enviar mensaje por Instagram |
| `GET` | `/home/RedesSociales/facebook/messages` | `RedesSociales.facebook.messages` | Bandeja de entrada de Facebook |
| `POST` | `/home/RedesSociales/facebook/messages` | `RedesSociales.facebook.messages.send` | Enviar mensaje por Facebook |
