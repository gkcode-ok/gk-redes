# Estándar GK-Code para Controladores del paquete

## Objetivo

Definir cómo se construyen los controladores de `GKCode\Redes\Controllers\` para convivir con la base del anfitrión.

## Controladores existentes

| Controlador | Extiende | Responsabilidad |
| :--- | :--- | :--- |
| `SocialConnectionController` | `App\Http\Controllers\BaseController` | CRUD de conexiones, `combo`, mensajes, publicación, diagnóstico de token, desconexión |
| `SocialOAuthController` | `App\Http\Controllers\Controller` | Redirect y callback OAuth de Facebook e Instagram |

## Reglas obligatorias

- Declarar `protected $modelo` y `protected $mainModel = SocialConnection::class;` en el controlador basado en `BaseController`.
- **No sobreescribir `__construct()`**: puede romper la base del anfitrión. Resolver servicios con un helper privado:
  ```php
  private function meta(): MetaGraphService
  {
      return app(MetaGraphService::class);
  }
  ```
- **Sin transacciones manuales:** `BaseController::callAction()` administra la transacción.
- **Aislamiento:** toda consulta parte de `queryByUser()`; `currentUserId()` aborta con 403 sin sesión.
- **Validación acotada:** `Rule::exists(...)->where('user_id', ...)` y `Rule::unique(...)` por `(user_id, red)`; `Rule::in` para `red` y tipos de acción. Prohibido `'exists:tabla,id'` sin scope.
- **Respuesta uniforme:** arrays `['status' => 0|-1, 'descripcion' => '...', 'data' => ...]`; en listados, además `generalConfig`.
- **Meta:** toda llamada con `Http::timeout($this->meta()->httpTimeout())`; versiones y bases desde `MetaGraphService` (`facebookGraphBase()`, `instagramGraphBase()`).
- Lógica extensa o compartida con Meta → `MetaGraphService`; reglas repetidas (p. ej. validación de `store`/`update`) → método privado (`connectionRules`).
- No registrar tokens ni secretos; no ocultar excepciones con `try/catch` que silencie la auditoría.
- Redirecciones OAuth solo a `config('redes.oauth_redirect_home')` con códigos `msg` fijos.

## Métodos esperados

`index`, `filtro` (estático), `store`, `show`, `update`, `destroy`, `combo`, y las acciones propias (`instagramMessages`, `facebookMessages`, `sendFacebookMessage`, `sendInstagramMessage`, `publicarPrueba`, `publicarPruebaFacebook`, `diagnosticoToken`, `desconectar`).

## Rutas

Se declaran en `routes/web.php` dentro del grupo con `config('redes.route_prefix')` y `config('redes.middleware')`. Nombres `RedesSociales.*` (superficie pública). Una acción nueva necesita ruta, nombre y entrada en `README.md` y `CHANGELOG.md`.

## Antipatrones

- Controladores con reglas de negocio embebidas y duplicadas entre flujos Facebook/Instagram.
- `SocialConnection::find($id)` con datos del request sin acotar por usuario.
- Llamadas HTTP sin timeout o dentro de bucles sin `Http::pool`/caché.
- Valores del anfitrión hardcodeados (prefijos, versión de Graph, URL de retorno).
- Respuestas con estructuras distintas a `status`/`descripcion`.

## Checklist para una acción nueva

1. Validación acotada al usuario.
2. Delegar lo compartido en `MetaGraphService`.
3. Timeouts y manejo de errores de Meta sin exponer secretos.
4. Respuesta uniforme.
5. Ruta nombrada dentro del grupo configurable.
6. `php -l`, README y CHANGELOG.
