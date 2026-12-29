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
        'user_id',
        'red',
        'nombre_conexion',
        'identificador',
        'app_id',
        'app_secret',
        'access_token',
        'user_access_token',
        'token_expires_at',
        'refresh_token',
        'oauth_provider',
        'webhook_url',
        'url_perfil',
        'tipo_accion_publicar',
        'texto_accion_publicar',
        'enlace_accion_publicar',
        'estado',
        'metadatos',
        'ultimo_sync_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'estado' => 'boolean',
        'metadatos' => 'array',
        'token_expires_at' => 'datetime',
        'ultimo_sync_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // El token de usuario de larga duración nunca debe salir en respuestas JSON.
    protected $hidden = ['user_access_token'];

    protected $appends = ['configuracion'];

    public static function generalConfig(string $titulo = 'Redes Sociales', string $icon = 'mdi-share-variant'): array
    {
        return parent::generalConfig($titulo, $icon);
    }
}
