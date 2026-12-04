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
    // Check if the table already exists before attempting to create it.
    if (!Schema::hasTable('academic_years')) {
      Schema::create('academic_years', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->string('year'); // e.g., "2025"
        $table->enum('status', ['active', 'closed'])->default('active');
        $table->timestamp('closed_at')->nullable();
        $table->foreignId('closed_by')->nullable()->constrained('users')->onDelete('set null');
        $table->text('closure_notes')->nullable();
        $table->json('closure_summary')->nullable(); // Store stats at closure time
        $table->timestamps();

        // Ensure one record per school per year
        $table->unique(['school_id', 'year']);

        // Index for quick lookups
        $table->index(['school_id', 'status']);
      });
    }
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('academic_years');
  }
};
