<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    if (!Schema::hasTable('deactivation_logs')) {
      
      Schema::create('deactivation_logs', function (Blueprint $table) {
        $table->id();

        // Entity information
        $table->string('entity_type'); // 'student', 'teacher', 'user'
        $table->unsignedBigInteger('entity_id');
        $table->string('entity_name'); // Store name for historical reference

        // Action details
        $table->enum('action', ['deactivate', 'reactivate']);
        $table->text('reason')->nullable();
        $table->json('metadata')->nullable(); // For additional context like bulk operation info

        // Audit trail
        $table->foreignId('performed_by')->constrained('users')->onDelete('cascade');
        $table->string('performed_by_name'); // Store name for historical reference
        $table->timestamp('performed_at')->useCurrent();

        // School context
        $table->foreignId('school_id')->constrained()->onDelete('cascade');

        $table->timestamps();

        // Indexes for better query performance
        $table->index(['entity_type', 'entity_id']);
        $table->index(['school_id', 'performed_at']);
        $table->index(['performed_by', 'performed_at']);
      });
    }
  }

  public function down()
  {
    Schema::dropIfExists('deactivation_logs');
  }
};
