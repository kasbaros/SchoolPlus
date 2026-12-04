<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Results/Marks Module for Uganda Schools
   * Handles individual subject results and overall student results
   */
  public function up(): void
  {
    // Individual subject results per student per exam
    Schema::create('results', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('exam_id');
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('subject_id');
      $table->unsignedBigInteger('class_id');

      // Score and grading
      $table->decimal('score', 5, 2)->nullable(); // Actual results obtained
      $table->string('grade', 5)->nullable(); // e.g., A, B, D1, D2
      $table->string('grade_label', 50)->nullable(); // e.g., Distinction, Credit
      $table->integer('points')->nullable(); // Points for aggregate
      $table->string('color', 10)->nullable(); // Grade color for UI

      // Rankings
      $table->integer('subject_rank')->nullable(); // Rank in this subject (class)
      $table->integer('subject_total_students')->nullable(); // Total students for ranking

      // Status
      $table->enum('status', ['draft', 'submitted', 'approved'])->default('draft');
      $table->text('remarks')->nullable(); // Subject teacher's comment

      // Audit
      $table->unsignedBigInteger('entered_by')->nullable();
      $table->timestamp('entered_at')->nullable();
      $table->unsignedBigInteger('approved_by')->nullable();
      $table->timestamp('approved_at')->nullable();

      $table->timestamps();

      // Unique constraint: one result per student/subject/exam
      $table->unique(['exam_id', 'student_id', 'subject_id'], 'unique_student_subject_exam');

      $table->index(['school_id', 'exam_id']);
      $table->index(['school_id', 'class_id', 'exam_id']);
      $table->index(['student_id', 'exam_id']);

      $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
      $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
      $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
    });

    // Summary of student's overall performance per exam
    Schema::create('result_summaries', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('exam_id');
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('class_id');

      // Aggregated scores
      $table->integer('subjects_taken')->default(0);
      $table->decimal('total_marks', 8, 2)->default(0);
      $table->decimal('average', 5, 2)->nullable();
      $table->integer('total_points')->nullable(); // Sum of grade points

      // Overall grading (for aggregate systems)
      $table->string('overall_grade', 10)->nullable();
      $table->string('division', 20)->nullable(); // Div 1, Div 2, etc.

      // Ranking
      $table->integer('class_rank')->nullable();
      $table->integer('stream_rank')->nullable(); // If streams exist
      $table->integer('total_in_class')->nullable();

      // Remarks
      $table->text('class_teacher_remarks')->nullable();
      $table->text('head_teacher_remarks')->nullable();
      $table->enum('conduct', ['excellent', 'very_good', 'good', 'fair', 'poor'])->nullable();

      // Promotion
      $table->boolean('is_promoted')->nullable();
      $table->string('promoted_to')->nullable();

      // Status
      $table->enum('status', ['draft', 'submitted', 'approved', 'published'])->default('draft');

      $table->timestamps();

      $table->unique(['exam_id', 'student_id'], 'unique_student_exam_summary');

      $table->index(['school_id', 'exam_id']);
      $table->index(['school_id', 'class_id', 'exam_id']);

      $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
      $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('result_summaries');
    Schema::dropIfExists('results');
  }
};
