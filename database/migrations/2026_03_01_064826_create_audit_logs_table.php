<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('audit_logs', function (Blueprint $table) {
      $table->id();

      $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
      $table->foreignId('agency_id')->nullable()->constrained()->nullOnDelete();
      $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();

      $table->string('action');
      $table->json('meta')->nullable();

      $table->timestamps();

      $table->index(['agency_id', 'location_id', 'action']);
    });
  }

  public function down(): void {
    Schema::dropIfExists('audit_logs');
  }
};