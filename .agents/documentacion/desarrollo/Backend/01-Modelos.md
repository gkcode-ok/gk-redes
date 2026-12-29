# Estándar GK-Code para Modelos del paquete

## Objetivo

Definir cómo se escriben los modelos de `GKCode\Redes\Models\` (hoy `SocialConnection`) para integrarse con el anfitrión sin acoplarse a su infraestructura.

## Reglas obligatorias

- Ubicación: `src/Models/`, namespace `GKCode\Redes\Models`.
- Extender `App\Models\ModelGeneral` (aporta `generalConfig()` y `configuracion`).
- Declarar `table`, `primaryKey`, `timestamps`, `fillable` y `casts`.
- **No declarar `$connection`**: hereda la conexión activa del anfitrión.
- `SoftDeletes` cuando la tabla tenga `deleted_at`.
- `protected $appends = ['configuracion'];` y `generalConfig()` delegando en `parent::generalConfig()`.
- **`$hidden`:** todo token o credencial que no deba viajar en JSON. Hoy: `user_access_token`. Un atributo con cast `encrypted*` siempre va en `$hidden`.
- No agregar casts `encrypted` sobre columnas ya pobladas sin migración de datos: rompe la lectura de filas existentes.
- Lógica de consultas, atributos derivados y relaciones en el modelo; integraciones y reglas extensas en `Services`.
- Estado de uso: toda consulta del paquete se acota por `user_id` desde el controlador (`queryByUser()`).

## Estructura real

```php
<?php

namespace GKCode\Redes\Models;

use App\Models\ModelGeneral;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialConnection extends ModelGeneral
{
    use SoftDeletes;

    protected $table = 'social_connections';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'user_id', 'red', 'nombre_conexion', 'identificador', 'app_id', 'app_secret',
        'access_token', 'user_access_token', 'token_expires_at', 'refresh_token',
        'oauth_provider', 'webhook_url', 'url_perfil', 'tipo_accion_publicar',
        'texto_accion_publicar', 'enlace_accion_publicar', 'estado', 'metadatos', 'ultimo_sync_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'estado' => 'boolean',
        'metadatos' => 'array',
        'token_expires_at' => 'datetime',
        'ultimo_sync_at' => 'datetime',
    ];

    // El token de usuario de larga duración nunca debe salir en respuestas JSON.
    protected $hidden = ['user_access_token'];

    protected $appends = ['configuracion'];

    public static function generalConfig(string $titulo = 'Redes Sociales', string $icon = 'mdi-share-variant'): array
    {
        return parent::generalConfig($titulo, $icon);
    }
}
```

## Migraciones del paquete

- Viven en `database/migrations/` y las carga `RedesServiceProvider::loadMigrationsFrom()`.
- **Inmutables una vez publicadas:** no renombrar ni editar. Los cambios van en migraciones nuevas, aditivas y con `down()` funcional.
- Prestar atención al índice único `(user_id, red, nombre_conexion)` y a `SoftDeletes` (ver `Pitfalls.md`, punto 1).
- Columnas nuevas, nulables o con default para no romper filas existentes.
- Todo cambio de esquema es al menos `MINOR`; si rompe compatibilidad, `MAJOR`.

## Checklist para un modelo o columna nuevos

1. Migración nueva (aditiva y reversible).
2. `$fillable` y `$casts` actualizados.
3. Atributos sensibles en `$hidden`.
4. Sin `$connection`.
5. Acotar por `user_id` en los controladores.
6. `php -l` y entrada en `CHANGELOG.md`.
