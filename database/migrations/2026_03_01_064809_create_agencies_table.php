<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('agencies', function (Blueprint $table) {
      $table->id();
      $table->string('name')->nullable();
      $table->string('external_agency_id')->nullable()->index(); // if GHL provides one
      $table->string('status')->default('active'); // active/inactive
      $table->timestamps();
    });
  }

  public function down(): void {
    Schema::dropIfExists('agencies');
  }
};