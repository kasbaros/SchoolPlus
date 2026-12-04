<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('attendance_plans')) {
      Schema::create('attendance_plans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('school_id');
        $table->unsignedBigInteger('student_id');
        $table->decimal('current_attendance_rate', 5, 2);
        $table->decimal('target_attendance_rate', 5, 2);
        $table->enum('plan_type', ['improvement', 'monitoring', 'intervention', 'reintegration', 'early_warning']);
        $table->text('issues_identified');
        $table->json('strategies')->nullable();
        $table->json('support_required')->nullable();
        $table->boolean('parent_contacted')->default(false);
        $table->enum('contact_method', ['phone', 'email', 'meeting', 'home_visit', 'letter'])->nullable();
        $table->date('contact_date')->nullable();
        $table->boolean('follow_up_required')->default(true);
        $table->date('next_review_date');
        $table->enum('status', ['active', 'completed', 'paused', 'cancelled'])->default('active');
        $table->text('progress_notes')->nullable();
        $table->date('start_date');
        $table->date('end_date')->nullable();
        $table->unsignedBigInteger('created_by');
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->timestamps();

        $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

        $table->index(['school_id', 'student_id']);
        $table->index(['status', 'next_review_date']);
        $table->index('start_date');
        $table->index('current_attendance_rate');
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('attendance_plans');
  }
};
