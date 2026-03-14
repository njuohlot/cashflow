<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('oauth_connections', function (Blueprint $table) {
      $table->id();
      $table->foreignId('agency_id')->constrained()->cascadeOnDelete();

      // if tokens are per-location, set this.
      // if tokens are agency-wide, you can keep null and use agency_id only.
      $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();

      $table->text('access_token_encrypted');
      $table->text('refresh_token_encrypted')->nullable();
      $table->timestamp('expires_at')->nullable();

      $table->text('scopes')->nullable();

      $table->timestamps();

      $table->index(['agency_id', 'location_id']);
    });
  }

  public function down(): void {
    Schema::dropIfExists('oauth_connections');
  }
};