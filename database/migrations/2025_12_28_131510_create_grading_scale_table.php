<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Grading system for Uganda curriculum
   * Supports: CBC (A-E), Legacy O-Level (D1-F9), A-Level, Primary (Divisions)
   */
  public function up(): void
  {
    // Grading Scales (e.g., "CBC O-Level", "Legacy O-Level", "A-Level Principal")
    Schema::create('grading_scales', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->string('name'); // e.g., "CBC O-Level Grading"
      $table->string('code', 20); // e.g., "CBC_OLEVEL", "LEGACY_OLEVEL"
      $table->enum('education_level', ['nursery', 'primary', 'o_level', 'a_level', 'all']);
      $table->enum('type', [
        'cbc',           // New Competency-Based (A-E)
        'legacy',        // Old system (D1-F9)
        'ple',           // Primary Leaving Exam (Divisions)
        'alevel',        // A-Level (A-F with points)
        'nursery',       // Nursery (Developmental descriptors)
        'custom'         // School-defined
      ]);
      $table->text('description')->nullable();
      $table->boolean('is_default')->default(false);
      $table->boolean('is_active')->default(true);
      $table->timestamps();

      $table->index(['school_id', 'education_level']);
      $table->index(['school_id', 'is_default']);
    });

    // Grade Boundaries (e.g., A = 80-100, B = 65-79)
    Schema::create('grade_boundaries', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('grading_scale_id');
      $table->string('grade', 10); // e.g., "A", "D1", "Division 1"
      $table->string('grade_label', 50)->nullable(); // e.g., "Exceptional", "Distinction"
      $table->decimal('min_score', 5, 2); // Minimum score for this grade
      $table->decimal('max_score', 5, 2); // Maximum score for this grade
      $table->integer('points')->nullable(); // Points value (for A-Level, aggregates)
      $table->string('competency_descriptor')->nullable(); // For CBC: description of competency
      $table->string('color', 7)->nullable(); // Display color
      $table->integer('sort_order')->default(0);
      $table->timestamps();

      $table->foreign('grading_scale_id')->references('id')->on('grading_scales')->onDelete('cascade');
      $table->index('grading_scale_id');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('grade_boundaries');
    Schema::dropIfExists('grading_scales');
  }
};
