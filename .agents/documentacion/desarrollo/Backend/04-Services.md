# Estándar GK-Code para Services del paquete

## Objetivo

Definir cuándo crear un servicio en `GKCode\Redes\Services\` (carpeta `src/Services/`) y qué debe asumir.

## Cuándo usar un service

- Integraciones con APIs externas (Meta Graph API).
- Lógica reutilizable por varios controladores (`SocialConnectionController` y `SocialOAuthController`).
- Configuración derivada: versiones de Graph, timeouts, credenciales con respaldo.

## Cuándo no

- Una consulta simple que pertenece al modelo.
- Transformaciones pequeñas resolubles con accessors o helpers.
- Capas que no desacoplan nada.

## Ejemplo real: `MetaGraphService`

Centraliza:

- `facebookGraphVersion()`, `instagramGraphVersion()`, `facebookGraphBase()`, `instagramGraphBase()`: `redes.*` con respaldo en `services.*` y default `v25.0`.
- `httpTimeout()`: `max(5, redes.http_timeout)`.
- `facebookCredentials()`, `instagramCredentials()`: credenciales con respaldo, y `redirect` final con la ruta `RedesSociales.oauth.callback`.
- `oauthRedirectHome()`.
- `fetchAllFacebookPages()`: sigue `paging.next` con `limit=100`.
- `exchangeForLongLivedToken()`, `refreshInstagramLongLivedToken()`, `debugMetaToken()`.

Los controladores lo obtienen sin tocar su constructor:

```php
private function meta(): MetaGraphService
{
    return app(MetaGraphService::class);
}
```

## Reglas obligatorias

- Namespace `GKCode\Redes\Services`; clases sin estado de request: no leen `request()` ni devuelven respuestas HTTP (eso es del controlador).
- Toda llamada externa con `Http::timeout($this->httpTimeout())`.
- Devolver arrays homogéneos `['ok' => bool, 'descripcion' => ..., 'raw' => ...]` en errores, sin secretos.
- Registrar con `Log::warning` solo datos mínimos (estado HTTP, cuerpo de error de Meta), nunca tokens.
- Métodos cohesivos; no duplicar una integración que ya existe en el servicio.
- Cambiar la firma pública de un servicio usado por el anfitrión es `MAJOR`; si es solo interno, `MINOR`/`PATCH`.

## Checklist

1. Confirmar que no pertenece mejor al modelo.
2. Crear o ampliar la clase en `src/Services/`.
3. Mover allí la lógica compartida o externa.
4. Consumirla desde los controladores con `app(...)`.
5. Revisar secretos en logs y timeouts.
6. `php -l` y `CHANGELOG.md`.
