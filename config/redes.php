<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rutas
    |--------------------------------------------------------------------------
    | Prefijo y middlewares con los que se registran las rutas del paquete.
    */
    'route_prefix' => env('REDES_ROUTE_PREFIX', '/home/RedesSociales'),

    'middleware' => ['web', 'auth', 'verified', 'estadoverificar', 'blockip', 'isnotclient'],

    /*
    |--------------------------------------------------------------------------
    | Redirección tras OAuth
    |--------------------------------------------------------------------------
    */
    'oauth_redirect_home' => env('REDES_OAUTH_REDIRECT_HOME', '/home'),

    /*
    |--------------------------------------------------------------------------
    | Timeout (segundos) para las llamadas HTTP a Meta
    |--------------------------------------------------------------------------
    */
    'http_timeout' => (int) env('REDES_HTTP_TIMEOUT', 15),

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI') ?: rtrim((string) env('APP_URL'), '/') . '/home/RedesSociales/oauth/facebook/callback',
        'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v25.0'),
    ],

    'instagram' => [
        'client_id' => env('INSTAGRAM_CLIENT_ID'),
        'client_secret' => env('INSTAGRAM_CLIENT_SECRET'),
        'redirect' => env('INSTAGRAM_REDIRECT_URI') ?: rtrim((string) env('APP_URL'), '/') . '/home/RedesSociales/oauth/instagram/callback',
        'graph_version' => env('INSTAGRAM_GRAPH_VERSION', 'v25.0'),
    ],

];
