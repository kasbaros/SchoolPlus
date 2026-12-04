<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGradesTable extends Migration
{


  public function up()
  {
    Schema::create('grading-scales', function (Blueprint $table) {
      $table->id();
      $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
      $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
      $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
      $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
      $table->string('subject');
      $table->decimal('grade', 5, 2);
      $table->decimal('max_grade', 5, 2)->default(100.00);
      $table->decimal('min_passing_grade', 5, 2)->default(50.00);
      $table->string('letter_grade')->nullable();
      $table->decimal('gpa_value', 3, 2)->nullable();
      $table->string('grade_type');
      $table->enum('assessment_type', ['quiz', 'assignment', 'project', 'exam', 'homework', 'participation']);
      $table->date('assessment_date');
      $table->date('grading_period_start')->nullable();
      $table->date('grading_period_end')->nullable();
      $table->string('academic_year');
      $table->string('semester')->nullable();
      $table->boolean('is_final')->default(false);
      $table->boolean('is_published')->default(false);
      $table->text('remarks')->nullable();
      $table->text('improvement_areas')->nullable();
      $table->text('strengths')->nullable();
      $table->string('supporting_document')->nullable();
      $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
      $table->foreignId('graded_by')->constrained('users')->onDelete('cascade');
      $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('cascade');
      $table->timestamp('verified_at')->nullable();
      $table->timestamps();
      $table->softDeletes();

      $table->index(['school_id', 'student_id', 'subject_id', 'grade_type']);
      $table->index(['student_id', 'academic_year']);
      $table->index(['class_id', 'subject_id', 'assessment_date']);
    });
  }


  public function down()
  {
    Schema::dropIfExists('grading-scales');
  }
}
