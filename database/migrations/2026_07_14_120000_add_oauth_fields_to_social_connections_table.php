<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_connections', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users');
            $table->string('oauth_provider', 50)->nullable()->after('refresh_token');
            $table->timestamp('token_expires_at')->nullable()->after('access_token');
        });

        Schema::table('social_connections', function (Blueprint $table) {
            $table->dropUnique('social_connections_red_nombre_conexion_unique');
            $table->unique(['user_id', 'red', 'nombre_conexion'], 'social_connections_user_red_nombre_unique');
        });
    }

    public function down(): void
    {
        Schema::table('social_connections', function (Blueprint $table) {
            $table->dropUnique('social_connections_user_red_nombre_unique');
            $table->unique(['red', 'nombre_conexion'], 'social_connections_red_nombre_conexion_unique');

            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['oauth_provider', 'token_expires_at']);
        });
    }
};
