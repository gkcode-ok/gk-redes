<?php

namespace GKCode\Redes;

use Illuminate\Support\ServiceProvider;

class RedesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/redes.php',
            'redes'
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/redes.php' => config_path('redes.php'),
        ], 'redes-config');

        // Fallback no destructivo: si el proyecto anfitrión no definió
        // services.facebook, Socialite usa las credenciales de config/redes.php.
        if (empty(config('services.facebook.client_id')) && !empty(config('redes.facebook.client_id'))) {
            $existingFacebook = array_filter(
                (array) config('services.facebook', []),
                static fn ($value) => $value !== null && $value !== ''
            );

            config([
                'services.facebook' => array_merge((array) config('redes.facebook', []), $existingFacebook),
            ]);
        }

        $this->loadRoutesFrom(
            __DIR__ . '/../routes/web.php'
        );

        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );
    }
}
