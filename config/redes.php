<?php

return [
 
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

];
