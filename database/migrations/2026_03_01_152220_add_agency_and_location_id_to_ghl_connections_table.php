<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ghl_connections', function (Blueprint $table) {
            if (!Schema::hasColumn('ghl_connections', 'agency_id')) {
                $table->unsignedBigInteger('agency_id')->nullable()->index()->after('id');
            }
            if (!Schema::hasColumn('ghl_connections', 'location_id')) {
                $table->string('location_id')->nullable()->index()->after('agency_id');
            }
        });

        Schema::table('ghl_connections', function (Blueprint $table) {
            // Drop old unique if any (safe try)
            try { $table->dropUnique('ghl_connections_location_id_unique'); } catch (\Throwable $e) {}

            // Add correct composite unique
            $table->unique(['agency_id', 'location_id'], 'ghl_connections_agency_location_unique');
        });

        // Optional FK (uncomment if you want)
        // Schema::table('ghl_connections', function (Blueprint $table) {
        //     $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
        // });
    }

    public function down(): void
    {
        Schema::table('ghl_connections', function (Blueprint $table) {
            try { $table->dropUnique('ghl_connections_agency_location_unique'); } catch (\Throwable $e) {}

            if (Schema::hasColumn('ghl_connections', 'location_id')) {
                $table->dropColumn('location_id');
            }
            if (Schema::hasColumn('ghl_connections', 'agency_id')) {
                $table->dropColumn('agency_id');
            }
        });
    }
};