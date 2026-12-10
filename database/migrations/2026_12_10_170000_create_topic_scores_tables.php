<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O-level continuous assessment, topic by topic.
 *
 * A school lists the topics it teaches per subject, class (S1–S4) and term;
 * teachers score each learner 1, 2 or 3 on each topic. The topic list is
 * kept from year to year; scores belong to a term.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('assessment_topics', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('subject_id');
      $table->unsignedTinyInteger('class_level'); // 11–14 = S1–S4
      $table->unsignedTinyInteger('term_number'); // 1, 2 or 3
      $table->string('name', 160);
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->timestamps();

      $table->index(['school_id', 'subject_id', 'class_level', 'term_number'], 'assessment_topics_lookup');
      $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
    });

    Schema::create('topic_scores', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('topic_id');
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('class_id');
      $table->unsignedBigInteger('term_id');
      $table->unsignedTinyInteger('score'); // 1, 2 or 3
      $table->unsignedBigInteger('entered_by')->nullable();
      $table->timestamps();

      $table->unique(['topic_id', 'student_id', 'term_id'], 'topic_scores_one_per_term');
      $table->index(['school_id', 'term_id', 'student_id']);
      $table->foreign('topic_id')->references('id')->on('assessment_topics')->onDelete('cascade');
      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
      $table->foreign('term_id')->references('id')->on('terms')->onDelete('cascade');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('topic_scores');
    Schema::dropIfExists('assessment_topics');
  }
};
