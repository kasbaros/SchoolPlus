<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Run the migrations.
   *
   * Fee components break down a fees structure into itemized parts
   * (e.g., Tuition, Transport, Meals) for detailed reporting and transparency.
   */
  public function up(): void
  {
    Schema::create('fee_components', function (Blueprint $table) {
      $table->id();
      $table->foreignId('fees_structure_id')
        ->constrained('fees_structures')
        ->onDelete('cascade');
      $table->foreignId('school_id')
        ->constrained()
        ->onDelete('cascade');

      // Component identification
      $table->string('name', 100);  // Custom name: "School Tuition", "Lunch Program"

      // Standardized type for reporting/aggregation
      $table->enum('type', [
        'tuition',      // Core school fees
        'boarding',     // Accommodation fees
        'transport',    // Bus/transport fees
        'meals',        // Lunch, breakfast programs
        'uniform',      // Uniform, PE kit
        'development',  // Development levy, building fund
        'activity',     // Sports, music, clubs
        'examination',  // Exam fees, registration
        'material',     // Books, stationery
        'medical',      // Clinic, health insurance
        'ict',          // Computer lab, technology fees
        'library',      // Library fees
        'other'         // Miscellaneous
      ])->default('other');

      $table->decimal('amount', 12, 2);

      // Optional flags for future use
      $table->boolean('is_mandatory')->default(true);
      $table->boolean('is_refundable')->default(false);

      // Optional description for clarity
      $table->string('description', 255)->nullable();

      // Display order within the structure
      $table->unsignedSmallInteger('sort_order')->default(0);

      $table->timestamps();

      // Indexes for performance
      $table->index(['fees_structure_id', 'type']);
      $table->index(['school_id', 'type']);

      // Prevent duplicate component names within same structure
      $table->unique(['fees_structure_id', 'name'], 'unique_component_per_structure');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('fee_components');
  }
};
