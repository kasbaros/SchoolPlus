<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('academic_interventions')) {
      Schema::create('academic_interventions', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('school_id');
        $table->unsignedBigInteger('student_id');
        $table->string('intervention_type');
        $table->enum('priority_level', ['low', 'medium', 'high', 'critical'])->default('medium');
        $table->enum('status', ['planned', 'active', 'completed', 'cancelled', 'on_hold'])->default('planned');

        $table->text('identified_issues');
        $table->json('affected_subjects')->nullable();
        $table->decimal('current_performance', 5, 2)->nullable();
        $table->decimal('target_performance', 5, 2)->nullable();

        $table->text('intervention_description');
        $table->json('strategies')->nullable();
        $table->json('resources_needed')->nullable();
        $table->json('stakeholders')->nullable();

        $table->date('start_date');
        $table->date('expected_end_date');
        $table->date('actual_end_date')->nullable();
        $table->json('milestone_dates')->nullable();

        $table->text('progress_notes')->nullable();
        $table->decimal('progress_percentage', 5, 2)->default(0);
        $table->json('progress_history')->nullable();

        $table->decimal('final_performance', 5, 2)->nullable();
        $table->text('outcome_notes')->nullable();
        $table->enum('success_level', ['unsuccessful', 'partially_successful', 'successful', 'highly_successful'])->nullable();

        $table->unsignedBigInteger('created_by');
        $table->unsignedBigInteger('assigned_to')->nullable();
        $table->timestamp('last_reviewed_at')->nullable();
        $table->unsignedBigInteger('last_reviewed_by')->nullable();
        $table->timestamps();

        $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');
        $table->foreign('last_reviewed_by')->references('id')->on('users')->onDelete('set null');

        $table->index(['school_id', 'student_id']);
        $table->index(['status', 'priority_level']);
        $table->index(['start_date', 'expected_end_date']);
        $table->index('intervention_type');
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('academic_interventions');
  }
};
