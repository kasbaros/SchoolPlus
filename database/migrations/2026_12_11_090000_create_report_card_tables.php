<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The redesigned term report cards: comments per learner per term, a code per
 * printed card for its QR check, learner photos and per-school card settings.
 * (A-level paper marks already live in result_papers.)
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('report_card_remarks', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('student_id')->constrained()->cascadeOnDelete();
      $table->foreignId('term_id')->constrained()->cascadeOnDelete();
      $table->text('class_teacher_comment')->nullable();
      $table->text('head_teacher_comment')->nullable();
      $table->string('conduct', 60)->nullable();
      $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->unique(['school_id', 'student_id', 'term_id'], 'rc_remarks_unique');
    });

    Schema::create('report_card_issues', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('student_id')->constrained()->cascadeOnDelete();
      $table->foreignId('term_id')->constrained()->cascadeOnDelete();
      $table->string('code', 24)->unique();
      $table->json('summary');
      $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('issued_at');
      $table->timestamps();
      $table->index(['school_id', 'student_id', 'term_id']);
    });

    Schema::table('students', function (Blueprint $table) {
      $table->string('photo')->nullable()->after('LIN');
    });

    Schema::table('schools', function (Blueprint $table) {
      $table->json('report_card_settings')->nullable()->after('levels');
    });

  }

  public function down(): void
  {
    Schema::table('schools', fn(Blueprint $t) => $t->dropColumn('report_card_settings'));
    Schema::table('students', fn(Blueprint $t) => $t->dropColumn('photo'));
    Schema::dropIfExists('report_card_issues');
    Schema::dropIfExists('report_card_remarks');
  }
};
