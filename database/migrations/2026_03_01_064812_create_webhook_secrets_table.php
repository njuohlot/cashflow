<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('webhook_secrets', function (Blueprint $table) {
      $table->id();
      $table->foreignId('location_id')->constrained()->cascadeOnDelete();

      // store hash, not raw
      $table->string('secret_hash');
      $table->timestamp('last_rotated_at')->nullable();

      $table->timestamps();

      $table->unique('location_id');
    });
  }

  public function down(): void {
    Schema::dropIfExists('webhook_secrets');
  }
};