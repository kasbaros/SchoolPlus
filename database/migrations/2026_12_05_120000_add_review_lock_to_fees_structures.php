<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One edit per fee structure before its term is billed.
 *
 * reviewed_at/by: when someone edited the structure or marked it reviewed.
 * After that it is locked until an admin reopens it (reopened_* plus a reason).
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->timestamp('reviewed_at')->nullable()->after('needs_review');
      $table->unsignedBigInteger('reviewed_by')->nullable()->after('reviewed_at');
      $table->timestamp('reopened_at')->nullable()->after('reviewed_by');
      $table->unsignedBigInteger('reopened_by')->nullable()->after('reopened_at');
      $table->string('reopen_reason', 500)->nullable()->after('reopened_by');

      $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
      $table->foreign('reopened_by')->references('id')->on('users')->nullOnDelete();
    });
  }

  public function down(): void
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropForeign(['reviewed_by']);
      $table->dropForeign(['reopened_by']);
      $table->dropColumn(['reviewed_at', 'reviewed_by', 'reopened_at', 'reopened_by', 'reopen_reason']);
    });
  }
};
