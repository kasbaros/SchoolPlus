<?php
//
//use Illuminate\Database\Migrations\Migration;
//use Illuminate\Database\Schema\Blueprint;
//use Illuminate\Support\Facades\Schema;
//
//return new class extends Migration {
//  /**
//   * Create subject_teacher pivot table
//   * Tracks which teachers teach which subjects (and optionally to which classes)
//   */
//  public function up(): void
//  {
//    Schema::create('subject_teacher', function (Blueprint $table) {
//      $table->id();
//
//      // Foreign keys
//      $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
//      $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
//
//      // Optional: which class does this teacher teach this subject to
//      $table->unsignedBigInteger('class_id')->nullable();
//      $table->foreign('class_id')->references('id')->on('classes')->nullOnDelete();
//
//      // Teacher's role for this assignment
//      $table->enum('role', ['primary', 'assistant', 'substitute', 'co-teacher'])->default('primary');
//
//      // Alternative: Keep both for backward compatibility
//      // $table->boolean('is_primary')->default(true);
//
//      // Academic year this assignment is for
//      $table->string('academic_year', 9)->nullable(); // e.g., "2024/2025"
//
//      // Assignment dates for tracking
//      $table->date('assignment_start_date')->nullable();
//      $table->date('assignment_end_date')->nullable();
//
//      // Status
//      $table->boolean('is_active')->default(true);
//
//      // Additional notes
//      $table->text('notes')->nullable();
//
//      $table->timestamps();
//
//      // Unique constraint: one teacher per subject per class per year
//      $table->unique(
//        ['subject_id', 'teacher_id', 'class_id', 'academic_year'],
//        'unique_subject_teacher_class_year'
//      );
//
//      // Indexes for common queries
//      $table->index(['teacher_id', 'is_active'], 'subject_teacher_teacher_active');
//      $table->index(['subject_id', 'is_active'], 'subject_teacher_subject_active');
//      $table->index(['class_id', 'academic_year'], 'subject_teacher_class_year');
//      $table->index(['academic_year', 'is_active'], 'subject_teacher_year_active');
//      $table->index(['subject_id', 'class_id', 'is_active'], 'subject_teacher_subject_class_active');
//      $table->index(['teacher_id', 'academic_year', 'is_active'], 'subject_teacher_teacher_year_active');
//    });
//  }
//
//  public function down(): void
//  {
//    Schema::dropIfExists('subject_teacher');
//  }
//};


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    if (!Schema::hasTable('subject_teacher')) {
      // SCENARIO 1: Table does not exist - Full Creation
      Schema::create('subject_teacher', function (Blueprint $table) {
        $table->id();
        $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
        $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
        $table->unsignedBigInteger('class_id')->nullable();
        $table->foreign('class_id')->references('id')->on('classes')->nullOnDelete();
        $table->enum('role', ['primary', 'assistant', 'substitute', 'co-teacher'])->default('primary');
        $table->string('academic_year', 9)->nullable();
        $table->date('assignment_start_date')->nullable();
        $table->date('assignment_end_date')->nullable();
        $table->boolean('is_active')->default(true);
        $table->text('notes')->nullable();
        $table->timestamps();

        $table->unique(['subject_id', 'teacher_id', 'class_id', 'academic_year'], 'unique_subject_teacher_class_year');
        $table->index(['teacher_id', 'is_active'], 'subject_teacher_teacher_active');
        $table->index(['subject_id', 'is_active'], 'subject_teacher_subject_active');
        $table->index(['class_id', 'academic_year'], 'subject_teacher_class_year');
        $table->index(['academic_year', 'is_active'], 'subject_teacher_year_active');
        $table->index(['subject_id', 'class_id', 'is_active'], 'subject_teacher_subject_class_active');
        $table->index(['teacher_id', 'academic_year', 'is_active'], 'subject_teacher_teacher_year_active');
      });
    } else {
      // SCENARIO 2: Table exists - Selective Updates
      Schema::table('subject_teacher', function (Blueprint $table) {
        if (!Schema::hasColumn('subject_teacher', 'role')) {
          $table->enum('role', ['primary', 'assistant', 'substitute', 'co-teacher'])->default('primary')->after('class_id');
        }

        if (!Schema::hasColumn('subject_teacher', 'assignment_start_date')) {
          $table->date('assignment_start_date')->nullable()->after('academic_year');
          $table->date('assignment_end_date')->nullable()->after('assignment_start_date');
        }

        if (!Schema::hasColumn('subject_teacher', 'notes')) {
          $table->text('notes')->nullable()->after('is_active');
        }

        // Drop the old 'is_primary' if it exists to clean up
        if (Schema::hasColumn('subject_teacher', 'is_primary')) {
          $table->dropColumn('is_primary');
        }
      });
    }
  }

  public function down(): void
  {
    // Be careful here: usually, we drop the whole table,
    // but in a conditional migration, you might want to leave it if it pre-existed.
    Schema::dropIfExists('subject_teacher');
  }
};
