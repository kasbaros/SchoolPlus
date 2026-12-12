<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** History of student imports, so the latest one can be undone. */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('student_imports', function (Blueprint $t) {
      $t->id();
      $t->unsignedBigInteger('school_id')->index();
      $t->unsignedBigInteger('user_id')->nullable();
      $t->string('mode', 10);  // add | update
      $t->string('file_name', 191)->nullable();
      $t->unsignedBigInteger('term_id')->nullable();
      $t->unsignedInteger('saved_count')->default(0);
      $t->unsignedInteger('skipped_count')->default(0);
      $t->unsignedInteger('failed_count')->default(0);
      $t->timestamp('undone_at')->nullable();
      $t->unsignedBigInteger('undone_by')->nullable();
      $t->timestamps();
    });

    Schema::create('student_import_items', function (Blueprint $t) {
      $t->id();
      $t->foreignId('student_import_id')->constrained('student_imports')->cascadeOnDelete();
      // No foreign key: an undone add deletes the student but the row stays as history.
      $t->unsignedBigInteger('student_id')->nullable()->index();
      $t->unsignedInteger('line')->nullable();
      $t->string('action', 10);  // added | updated
      $t->json('before')->nullable();
      $t->json('after')->nullable();
      $t->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('student_import_items');
    Schema::dropIfExists('student_imports');
  }
};
