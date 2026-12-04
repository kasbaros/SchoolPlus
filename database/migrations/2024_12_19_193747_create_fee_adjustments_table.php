<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    Schema::create('fee_adjustments', function (Blueprint $table) {
      $table->id();
      $table->string('fee_name');
      $table->decimal('amount', 10, 2);
      $table->enum('adjustment_type', ['increment', 'decrement']);
      $table->timestamps();
    });
  }



  public function down(): void
  {
    Schema::dropIfExists('fee_adjustments');
  }
};
