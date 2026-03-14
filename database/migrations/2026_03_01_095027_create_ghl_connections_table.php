<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('ghl_connections', function (Blueprint $table) {
      $table->id();

      // HighLevel identifiers
      $table->string('company_id')->nullable();     // returned on token response for Company tokens :contentReference[oaicite:1]{index=1}
      $table->string('user_type')->nullable();      // Company or Location :contentReference[oaicite:2]{index=2}

      // Tokens (store encrypted)
      $table->text('access_token');
      $table->text('refresh_token')->nullable();
      $table->timestamp('expires_at')->nullable();

      $table->text('scope')->nullable();
      $table->boolean('is_bulk_installation')->default(false);

      $table->timestamps();
    });

    Schema::create('ghl_locations', function (Blueprint $table) {
      $table->id();
      $table->foreignId('ghl_connection_id')->constrained()->cascadeOnDelete();

      $table->string('location_id')->index();
      $table->string('name')->nullable();

      // Location token (encrypted)
      $table->text('location_access_token')->nullable();
      $table->text('location_refresh_token')->nullable();
      $table->timestamp('location_expires_at')->nullable();

      // Your UI status
      $table->boolean('active')->default(true);

      $table->timestamps();

      $table->unique(['ghl_connection_id', 'location_id']);
    });
  }

  public function down(): void {
    Schema::dropIfExists('ghl_locations');
    Schema::dropIfExists('ghl_connections');
  }
  };
