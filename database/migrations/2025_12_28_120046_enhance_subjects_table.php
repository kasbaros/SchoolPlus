<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Enhance subjects table to support Uganda's education curriculum
   * Supports: Nursery (Learning Areas), Primary, O-Level, A-Level
   */
  public function up(): void
  {
    Schema::table('subjects', function (Blueprint $table) {
      // Subject identification
      $table->string('code', 10)->nullable()->after('name'); // e.g., ENG, MAT, PHY
      $table->string('short_name', 50)->nullable()->after('code'); // e.g., English, Maths

      // Education level classification
      $table->enum('education_level', [
        'nursery',      // Pre-primary (Baby, Middle, Top class)
        'primary',      // P1-P7
        'o_level',      // S1-S4 (Lower Secondary)
        'a_level',      // S5-S6 (Upper Secondary)
        'all'           // Applies to multiple levels
      ])->default('o_level')->after('short_name');

      // Subject categorization
      $table->enum('category', [
        'compulsory',   // Must be taken
        'elective',     // Optional choice
        'core',         // Core subject (for Primary)
        'learning_area' // For nursery (7 learning areas)
      ])->default('compulsory')->after('education_level');

      // Subject type/department
      $table->enum('type', [
        'science',
        'humanities',
        'language',
        'practical',    // Skills-based subjects
        'arts',
        'religious',
        'physical',
        'vocational',
        'learning_area' // For nursery
      ])->default('humanities')->after('category');

      // A-Level specific
      $table->boolean('is_principal')->default(false)->after('type'); // Principal subject
      $table->boolean('is_subsidiary')->default(false)->after('is_principal'); // Subsidiary subject

      // Exam configuration
      $table->tinyInteger('papers_count')->default(1)->after('is_subsidiary'); // Number of papers (1, 2, or 3)
      $table->decimal('max_score', 5, 2)->default(100.00)->after('papers_count');
      $table->decimal('pass_score', 5, 2)->default(40.00)->after('max_score');

      // Level restrictions (which class levels can take this subject)
      $table->json('applicable_levels')->nullable()->after('pass_score'); // e.g., [11,12,13,14] for S1-S4

      // Additional info
      $table->text('description')->nullable()->after('applicable_levels');
      $table->string('color', 7)->nullable()->after('description'); // Hex color for UI
      $table->string('icon', 50)->nullable()->after('color'); // Icon class
      $table->integer('sort_order')->default(0)->after('icon');
      $table->boolean('is_active')->default(true)->after('sort_order');

      // Indexes
      $table->index(['school_id', 'education_level']);
      $table->index(['school_id', 'category']);
      $table->index(['school_id', 'is_active']);
    });
  }

  public function down(): void
  {
    Schema::table('subjects', function (Blueprint $table) {
      $table->dropIndex(['school_id', 'education_level']);
      $table->dropIndex(['school_id', 'category']);
      $table->dropIndex(['school_id', 'is_active']);

      $table->dropColumn([
        'code',
        'short_name',
        'education_level',
        'category',
        'type',
        'is_principal',
        'is_subsidiary',
        'papers_count',
        'max_score',
        'pass_score',
        'applicable_levels',
        'description',
        'color',
        'icon',
        'sort_order',
        'is_active'
      ]);
    });
  }
};
