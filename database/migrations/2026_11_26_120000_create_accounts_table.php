<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Chart of accounts: one list of ledger accounts per school.
   * Accounts nest one level (or more) under a parent of the same type.
   */
  public function up(): void
  {
    Schema::create('accounts', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->string('code', 10);
      $table->string('name', 120);
      $table->enum('type', ['asset', 'liability', 'equity', 'income', 'expense']);
      $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
      $table->enum('normal_balance', ['debit', 'credit']);
      $table->string('description', 255)->nullable();
      $table->boolean('is_system')->default(false);
      $table->boolean('is_active')->default(true);
      $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->softDeletes();

      $table->unique(['school_id', 'code']);
      $table->index(['school_id', 'type']);
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('accounts');
  }
};
