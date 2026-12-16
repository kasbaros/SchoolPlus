<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Duty roster: kinds of duty (Teacher on duty, Weekend duty…), who is on each turn,
 * and the daily report the team on duty writes. Three new tables; nothing else changes.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('duty_types', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
      $table->string('name', 60);
      $table->string('rotation', 12)->default('weekly'); // weekly (Mon–Fri) | weekend (Sat–Sun)
      $table->unsignedTinyInteger('per_turn')->default(2); // teachers on each turn
      $table->boolean('has_report')->default(true);
      $table->boolean('is_active')->default(true);
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->timestamps();
      $table->unique(['school_id', 'name']);
    });

    Schema::create('duty_assignments', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
      $table->foreignId('duty_type_id')->constrained('duty_types')->cascadeOnDelete();
      $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
      $table->date('starts_on');
      $table->date('ends_on');
      $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
      $table->unsignedTinyInteger('position')->default(1); // 1 = lead
      $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->unique(['duty_type_id', 'starts_on', 'teacher_id']);
      $table->index(['school_id', 'starts_on']);
    });

    Schema::create('duty_reports', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
      $table->foreignId('duty_type_id')->constrained('duty_types')->cascadeOnDelete();
      $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
      $table->date('report_date');
      $table->string('status', 10)->default('draft'); // draft | submitted
      $table->json('data')->nullable();      // morning, sick bay, grounds, remarks, handover
      $table->json('incidents')->nullable(); // [{what, who, action, urgent}]
      $table->boolean('needs_head')->default(false);
      $table->foreignId('written_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('submitted_at')->nullable();
      $table->foreignId('seen_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('seen_at')->nullable();
      $table->timestamps();
      $table->unique(['duty_type_id', 'report_date']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('duty_reports');
    Schema::dropIfExists('duty_assignments');
    Schema::dropIfExists('duty_types');
  }
};
