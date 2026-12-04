<?php

// database/migrations/2025_12_10_create_school_fee_settings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::create('school_fee_settings', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->onDelete('cascade');

      // Allocation method: how payments are distributed to components
      $table->enum('allocation_method', [
        'priority',      // Pay components in specified order
        'proportional',  // Distribute proportionally across all
        'oldest_first',  // FIFO - oldest charges first
      ])->default('priority');

      // For 'priority' method: order of component types
      $table->json('allocation_order')->nullable();

      // Future settings
      $table->boolean('allow_partial_component_payment')->default(true);
      $table->boolean('auto_allocate_on_payment')->default(true);

      $table->timestamps();

      $table->unique('school_id');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('school_fee_settings');
  }
};
