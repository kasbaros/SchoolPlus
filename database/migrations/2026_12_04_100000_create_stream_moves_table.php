<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row each time a student changes stream within the same level
 * (for example S2 Winners to S2 Eagles), so the move has a reason,
 * a history and can be undone. Fees do not change: they follow the level.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('stream_moves', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
      $table->foreignId('from_class_id')->nullable()->constrained('classes')->nullOnDelete();
      $table->foreignId('to_class_id')->nullable()->constrained('classes')->nullOnDelete();
      $table->unsignedSmallInteger('level')->nullable();
      $table->string('academic_year', 20)->nullable();
      $table->string('reason', 40);
      $table->text('note')->nullable();
      $table->json('subject_changes')->nullable();   // {"moved": [row ids], "added": [row ids]}
      $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('undone_at')->nullable();
      $table->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();

      $table->index(['school_id', 'student_id']);
      $table->index(['school_id', 'created_at']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('stream_moves');
  }
};
