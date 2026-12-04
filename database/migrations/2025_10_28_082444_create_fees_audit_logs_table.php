<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    if (!Schema::hasTable('fees_audit_logs')) {
      Schema::create('fees_audit_logs', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id')->nullable()->index();
      $table->unsignedBigInteger('student_id')->nullable()->index();
      $table->unsignedBigInteger('term_id')->nullable()->index();
      $table->unsignedBigInteger('statement_id')->nullable()->index();

      $table->enum('operation_type', [
        'audit',
        'fix_term_fees',
        'fix_transition',
        'fix_balance_sequence',
        'delete_duplicate',
        'fix_negative_balance'
      ])->index();

      $table->enum('issue_type', [
        'orphaned_transitions',
        'orphaned_fees',
        'duplicate_term_fees',
        'negative_balances',
        'incorrect_term_fees_balance',
        'incorrect_transition_balance',
        'balance_sequence_breaks',
        'cross_term_inconsistencies',
        'date_ordering_issues',
        'missing_initial_records'
      ])->nullable()->index();

      $table->string('reference')->nullable();
      $table->decimal('old_balance', 15, 2)->nullable();
      $table->decimal('new_balance', 15, 2)->nullable();
      $table->decimal('old_amount', 15, 2)->nullable();
      $table->decimal('new_amount', 15, 2)->nullable();

      $table->text('description')->nullable();
      $table->json('metadata')->nullable();

      $table->boolean('was_auto_fixed')->default(false);
      $table->boolean('was_dry_run')->default(false);

      $table->unsignedBigInteger('performed_by')->nullable(); // User ID
      $table->string('performed_via')->default('command'); // command, job, api

      $table->timestamp('performed_at')->useCurrent();
      $table->timestamps();

      // Foreign keys
      $table->foreign('school_id')
        ->references('id')
        ->on('schools')
        ->onDelete('cascade');

      $table->foreign('student_id')
        ->references('id')
        ->on('students')
        ->onDelete('cascade');

      $table->foreign('term_id')
        ->references('id')
        ->on('terms')
        ->onDelete('cascade');

      $table->foreign('statement_id')
        ->references('id')
        ->on('student_statements')
        ->onDelete('set null');

      // Indexes for common queries
      $table->index(['school_id', 'term_id', 'performed_at']);
      $table->index(['student_id', 'performed_at']);
      $table->index(['operation_type', 'performed_at']);
      });
    }
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('fees_audit_logs');
  }
};
