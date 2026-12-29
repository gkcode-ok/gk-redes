# Contrato de integración con el proyecto anfitrión

## Alcance

Define qué espera `gkcode-ok/gk-redes` del proyecto que lo instala (por ejemplo `nexora-estudio`) y qué expone el paquete. Cualquier cambio que rompa este contrato requiere versión `MAJOR`.

## Dependencias del anfitrión

### PHP

| Elemento | Uso en el paquete |
| :--- | :--- |
| `App\Http\Controllers\BaseController` | Base de `SocialConnectionController` (`orderby`, `filtro`, `paginate`, auditoría, transacción por request) |
| `App\Http\Controllers\Controller` | Base de `SocialOAuthController` |
| `App\Models\ModelGeneral` | Base de `SocialConnection` (`generalConfig()`, `configuracion`) |
| Middlewares `web, auth, verified, estadoverificar, blockip, isnotclient` | Perímetro por defecto de las rutas (configurable) |
| Tabla `users` | Clave foránea de `social_connections.user_id` |
| `laravel/socialite`, `intervention/image-laravel` | Dependencias declaradas en `composer.json` |

### Frontend

| Elemento | Uso |
| :--- | :--- |
| Alias `@Redes` → `vendor/gkcode-ok/gk-redes/resources/js/components/RedesSociales` | Importar los componentes |
| `@GKModule/ComponentFuc.js` | `getData`, `acceso`, `buscar`, `ordenby`, `pagination`, `toUpdate`, `totalPagina` |
| `@Components/Otros/BtnDelete`, `@Components/Otros/Contenedor/ButtonCrud` | Eliminar y activar el CRUD |
| Componentes globales | `ContenedorIndex`, `ContenedorCrud`, `Tabla`, `Buscador`, `Paginacion`, `TotalPag`, `Load`, `BtnCrud` |
| Propiedades globales | `$gkaxios`, `$gkalert`, `$funciones`, `$estado` |

## Superficie pública del paquete

- **Rutas:** todas las `RedesSociales.*` bajo `config('redes.route_prefix')` (por defecto `/home/RedesSociales`), incluida `RedesSociales.diagnosticoToken`.
- **Configuración:** claves de `config/redes.php` (`route_prefix`, `middleware`, `oauth_redirect_home`, `http_timeout`, `facebook.*`, `instagram.*`).
- **Esquema:** tabla `social_connections` y sus tres migraciones publicadas.
- **Componentes Vue:** `index.vue`, `public/PublicationSocialMenu.vue`, `PublicacionAccion/index.vue` (props, eventos y slots).
- **Contrato de respuesta:** `{ status, descripcion, data }` (`status` 0 correcto, -1 error).

## Estado y deuda técnica conocida

- El CRUD manual muestra y edita `access_token`, `app_secret` y `refresh_token` en texto plano, y se guardan sin cifrar. Pendiente: modo solo-escritura y cifrado con migración de datos.
- Los adjuntos del `ChatPanel.vue` se seleccionan pero el backend aún no los envía.
- `MensajesInstagram/components/WireframeMockup.vue` no se usa.
- Directorios vacíos (`src/Enums/`, `state/`, `ComentariosFacebook/`) sin contenido.
- No existe suite de pruebas propia; la validación funcional se hace en el anfitrión.

## Responsabilidad del anfitrión al actualizar

`composer update gkcode-ok/gk-redes`, `php artisan migrate`, `php artisan optimize:clear`, recompilar assets y ejecutar su auditoría de seguridad y pruebas.
