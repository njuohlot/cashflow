<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('locations', function (Blueprint $table) {
      $table->id();
      $table->foreignId('agency_id')->constrained()->cascadeOnDelete();

      $table->string('location_id')->unique(); // GHL locationId
      $table->string('name')->nullable();

      $table->string('timezone')->nullable();
      $table->string('currency_code')->default('USD');

      $table->boolean('is_enabled')->default(true);

      // "deployment" tracking
      $table->timestamp('installed_snapshot_at')->nullable();

      $table->timestamps();

      $table->index(['agency_id', 'is_enabled']);
    });
  }

  public function down(): void {
    Schema::dropIfExists('locations');
  }
};