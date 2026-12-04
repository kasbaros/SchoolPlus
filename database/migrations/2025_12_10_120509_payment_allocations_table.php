<?php

// database/migrations/2025_12_10_create_payment_allocations_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::create('payment_allocations', function (Blueprint $table) {
      $table->id();

      // Link to the payment transaction
      $table->foreignId('statement_id')
        ->constrained('student_statements')
        ->onDelete('cascade');

      // Link to the component being paid
      $table->foreignId('fee_component_id')
        ->constrained('fee_components')
        ->onDelete('cascade');

      // Denormalized for faster queries
      $table->foreignId('student_id')
        ->constrained()
        ->onDelete('cascade');
      $table->foreignId('term_id')
        ->constrained('terms')
        ->onDelete('cascade');
      $table->foreignId('school_id')
        ->constrained()
        ->onDelete('cascade');

      // Amount allocated to this component from this payment
      $table->decimal('amount', 15, 2);

      // Track if this was auto-allocated or manually adjusted
      $table->enum('allocation_type', ['auto', 'manual'])->default('auto');

      $table->timestamps();

      // Indexes for common queries
      $table->index(['student_id', 'term_id']);
      $table->index(['fee_component_id', 'term_id']);
      $table->index(['school_id', 'term_id']);
      $table->index('statement_id');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('payment_allocations');
  }
};
