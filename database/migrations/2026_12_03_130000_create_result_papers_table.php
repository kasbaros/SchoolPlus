<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-paper marks for A-level subjects with more than one paper.
 * The subject's result row keeps the average score and the UNEB letter.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('result_papers', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id')->index();
      $table->foreignId('result_id')->constrained('results')->cascadeOnDelete();
      $table->unsignedTinyInteger('paper_no');
      $table->decimal('score', 5, 2);
      $table->unsignedTinyInteger('paper_grade');
      $table->timestamps();

      $table->unique(['result_id', 'paper_no']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('result_papers');
  }
};
