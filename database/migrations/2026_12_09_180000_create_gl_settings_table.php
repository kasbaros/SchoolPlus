<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school general ledger switch: when the books start, the opening entry,
 * and which account each fee event posts to. Fee lines dated on or after
 * start_date post to the journal automatically once enabled.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('gl_settings', function (Blueprint $table) {
      $table->foreignId('school_id')->primary()->constrained()->cascadeOnDelete();
      $table->boolean('enabled')->default(false);
      $table->date('start_date')->nullable();
      $table->foreignId('opening_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
      $table->json('accounts')->nullable();
      $table->timestamp('enabled_at')->nullable();
      $table->foreignId('enabled_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('last_swept_at')->nullable();
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('gl_settings');
  }
};
