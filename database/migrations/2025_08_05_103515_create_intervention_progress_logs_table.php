<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('intervention_progress_logs')) {
      Schema::create('intervention_progress_logs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('intervention_id');
        $table->date('log_date');
        $table->enum('log_type', ['progress_update', 'milestone_reached', 'strategy_change', 'resource_added', 'review_meeting', 'other']);
        $table->text('notes');
        $table->decimal('performance_score', 5, 2)->nullable();
        $table->json('data')->nullable();
        $table->unsignedBigInteger('logged_by');
        $table->timestamps();

        $table->foreign('intervention_id')->references('id')->on('academic_interventions')->onDelete('cascade');
        $table->foreign('logged_by')->references('id')->on('users')->onDelete('cascade');

        $table->index(['intervention_id', 'log_date']);
        $table->index('log_type');
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('intervention_progress_logs');
  }
};
