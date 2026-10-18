<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_connections', function (Blueprint $table) {
            $table->id();
            $table->string('red', 30)->index();
            $table->string('nombre_conexion', 120);
            $table->string('identificador', 150)->nullable();
            $table->string('app_id', 200)->nullable();
            $table->text('app_secret')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->string('webhook_url')->nullable();
            $table->string('url_perfil')->nullable();
            $table->string('tipo_accion_publicar', 20)->default('button');
            $table->string('texto_accion_publicar', 120)->nullable();
            $table->string('enlace_accion_publicar')->nullable();
            $table->boolean('estado')->default(true);
            $table->json('metadatos')->nullable();
            $table->timestamp('ultimo_sync_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['red', 'nombre_conexion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_connections');
    }
};
