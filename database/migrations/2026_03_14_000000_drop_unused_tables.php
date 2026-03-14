<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('oauth_connections');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ghl_locations');
        Schema::dropIfExists('ghl_connections');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('sessions');
    }

    public function down(): void
    {
        // These tables were legacy / unused storage tables. Recreate them via
        // the original Laravel and project migrations if needed.
    }
};
