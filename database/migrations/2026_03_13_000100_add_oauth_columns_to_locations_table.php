<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            if (! Schema::hasColumn('locations', 'access_token')) {
                $table->text('access_token')->nullable()->after('name');
            }

            if (! Schema::hasColumn('locations', 'refresh_token')) {
                $table->text('refresh_token')->nullable()->after('access_token');
            }

            if (! Schema::hasColumn('locations', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('refresh_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $columns = [];

            foreach (['access_token', 'refresh_token', 'expires_at'] as $column) {
                if (Schema::hasColumn('locations', $column)) {
                    $columns[] = $column;
                }
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
