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

        $this->loadRoutesFrom(
            __DIR__ . '/../routes/web.php'
        );

        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );
    }
}