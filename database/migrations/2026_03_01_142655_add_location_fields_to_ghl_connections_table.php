<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ghl_connections', function (Blueprint $table) {
      if (!Schema::hasColumn('ghl_connections', 'location_id')) {
                $table->string('location_id')->nullable()->index();
            }
        });

        // Optional but recommended: make location_id unique when not null
        // If you already have duplicates, clean them before adding unique.
        Schema::table('ghl_connections', function (Blueprint $table) {
            // Laravel doesn't support conditional unique easily; we’ll just do plain unique:
            // If this fails due to duplicates, tell me and I’ll give you the cleanup query.
            $table->unique('location_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ghl_connections', function (Blueprint $table) {
             $table->dropUnique(['location_id']);
            $table->dropColumn('location_id');
            });
    }
};
