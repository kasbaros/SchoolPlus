<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The UCE project: one integrated project per learner, done across S3 and
 * S4 on the theme UNEB releases for the cohort. UNEB reports the project
 * achievement separately on the certificate and doesn't grade a candidate
 * without one.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('learner_projects', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('class_id')->nullable(); // class when the project was set up
      $table->string('cohort_year', 9); // the learner's S3 year
      $table->string('theme', 255)->nullable();
      $table->string('title', 255)->nullable();
      $table->string('group_name', 120)->nullable(); // blank = individual project
      $table->unsignedBigInteger('supervisor_id')->nullable(); // users.id
      $table->string('stage', 20)->default('not_started');
      $table->json('phase_scores')->nullable(); // {phase_key: 1–4}
      $table->decimal('achievement', 5, 2)->nullable(); // percent, from the phase scores
      $table->text('notes')->nullable();
      $table->timestamp('assessed_at')->nullable();
      $table->unsignedBigInteger('updated_by')->nullable();
      $table->timestamps();

      $table->unique(['school_id', 'student_id', 'cohort_year'], 'learner_projects_one_per_cohort');
      $table->index(['school_id', 'cohort_year']);
      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('learner_projects');
  }
};
