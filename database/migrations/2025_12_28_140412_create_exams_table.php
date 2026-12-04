<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Exams Module for Uganda Schools
   * Handles exam sessions, types, and scheduling
   */
  public function up(): void
  {
    Schema::create('exams', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('term_id')->nullable();
      $table->unsignedBigInteger('grading_scale_id')->nullable();

      $table->string('name'); // e.g., "End of Term 1 Examinations 2025"
      $table->string('code', 30)->nullable(); // e.g., "EOT1-2025"

      $table->enum('type', [
        'bot',        // Beginning of Term
        'mid_term',   // Mid-Term
        'eot',        // End of Term
        'mock',       // Mock Exams
        'ple',        // Primary Leaving Examination
        'uce',        // Uganda Certificate of Education
        'uace',       // Uganda Advanced Certificate of Education
        'assessment', // Continuous Assessment
        'other'       // Other/Custom
      ]);

      $table->enum('education_level', ['nursery', 'primary', 'o_level', 'a_level', 'all']);

      $table->string('academic_year', 9); // e.g., "2025" or "2024/2025"

      $table->date('start_date');
      $table->date('end_date');

      $table->enum('status', [
        'draft',           // Being set up
        'scheduled',       // Ready, waiting to start
        'in_progress',     // Currently ongoing
        'marking',         // Exams done, marking in progress
        'completed',       // Marking complete
        'results_released' // Results published to students/parents
      ])->default('draft');

      $table->decimal('max_score', 5, 2)->default(100); // Maximum possible score
      $table->decimal('pass_score', 5, 2)->default(40); // Minimum pass score
      $table->decimal('weight', 5, 2)->default(100); // Weight in final grade calculation (%)

      $table->text('description')->nullable();
      $table->text('instructions')->nullable(); // General exam instructions

      $table->boolean('is_published')->default(false); // Whether results are visible
      $table->timestamp('published_at')->nullable();
      $table->unsignedBigInteger('published_by')->nullable();

      $table->boolean('is_active')->default(true);
      $table->timestamps();

      $table->index(['school_id', 'term_id']);
      $table->index(['school_id', 'academic_year']);
      $table->index(['school_id', 'status']);
      $table->index(['school_id', 'type']);

      $table->foreign('term_id')->references('id')->on('terms')->onDelete('set null');
      $table->foreign('grading_scale_id')->references('id')->on('grading_scales')->onDelete('set null');
    });

    // Exam-Class pivot (which classes are taking this exam)
    Schema::create('exam_class', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('exam_id');
      $table->unsignedBigInteger('class_id');
      $table->timestamps();

      $table->unique(['exam_id', 'class_id']);
      $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
      $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
    });

    // Exam-Subject pivot (which subjects are in this exam)
    Schema::create('exam_subject', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('exam_id');
      $table->unsignedBigInteger('subject_id');
      $table->date('exam_date')->nullable(); // Specific date for this subject
      $table->time('start_time')->nullable();
      $table->time('end_time')->nullable();
      $table->integer('duration_minutes')->nullable(); // Duration in minutes
      $table->decimal('max_score', 5, 2)->nullable(); // Override exam default
      $table->string('venue')->nullable();
      $table->text('notes')->nullable();
      $table->integer('sort_order')->default(0);
      $table->timestamps();

      $table->unique(['exam_id', 'subject_id']);
      $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
      $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('exam_subject');
    Schema::dropIfExists('exam_class');
    Schema::dropIfExists('exams');
  }
};
