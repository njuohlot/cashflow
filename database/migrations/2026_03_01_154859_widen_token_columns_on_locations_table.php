<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            // JWTs can be > 1000 chars, so use TEXT
            $table->text('access_token')->nullable()->change();
            $table->text('refresh_token')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            // Revert (only if you really want)
            $table->string('access_token', 255)->nullable()->change();
            $table->string('refresh_token', 255)->nullable()->change();
        });
    }
};