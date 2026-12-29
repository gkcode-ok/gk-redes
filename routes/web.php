<?php

use Illuminate\Support\Facades\Route;
use GKCode\Redes\Controllers\SocialConnectionController;
use GKCode\Redes\Controllers\SocialOAuthController;

Route::group([
    'prefix' => config('redes.route_prefix', '/home/RedesSociales'),
    'middleware' => config('redes.middleware', ['web', 'auth', 'verified', 'estadoverificar', 'blockip', 'isnotclient']),
], function () {
    Route::resource('/data', SocialConnectionController::class)
        ->names([
            'index' => 'RedesSociales.data.index',
            'create' => 'RedesSociales.data.create',
            'store' => 'RedesSociales.data.store',
            'show' => 'RedesSociales.data.show',
            'edit' => 'RedesSociales.data.edit',
            'update' => 'RedesSociales.data.update',
            'destroy' => 'RedesSociales.data.destroy',
        ]);

    Route::get('/combo', [SocialConnectionController::class, 'combo'])->name('RedesSociales.combo');
    Route::get('/oauth/{red}/redirect', [SocialOAuthController::class, 'redirect'])
        ->name('RedesSociales.oauth.redirect');
    Route::get('/oauth/{red}/callback', [SocialOAuthController::class, 'callback'])
        ->name('RedesSociales.oauth.callback');
    Route::post('/publicar-prueba', [SocialConnectionController::class, 'publicarPrueba'])
        ->name('RedesSociales.publicarPrueba');
    Route::put('/desconectar/{id}', [SocialConnectionController::class, 'desconectar'])
        ->name('RedesSociales.desconectar');
    Route::get('/diagnostico-token', [SocialConnectionController::class, 'diagnosticoToken'])
        ->name('RedesSociales.diagnosticoToken');

    Route::group(['prefix' => '/instagram'], function () {
        Route::get('/messages', [SocialConnectionController::class, 'instagramMessages'])
            ->name('RedesSociales.instagram.messages');
        Route::get('/message', [SocialConnectionController::class, 'instagramMessages'])
            ->name('RedesSociales.instagram.message');
    });
    Route::get('/facebook/messages', [SocialConnectionController::class, 'facebookMessages'])
        ->name('RedesSociales.facebook.messages');
    Route::post('/facebook/messages', [SocialConnectionController::class, 'sendFacebookMessage'])
        ->name('RedesSociales.facebook.messages.send');
    Route::post('/instagram/messages', [SocialConnectionController::class, 'sendInstagramMessage'])
        ->name('RedesSociales.instagram.messages.send');
});
