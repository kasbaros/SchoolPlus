<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mark entry closes when the next term starts. An admin can reopen one exam
 * for a few days; these columns record until when, by whom and why.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('exams', function (Blueprint $table) {
      $table->timestamp('reopened_until')->nullable()->after('published_by');
      $table->unsignedBigInteger('reopened_by')->nullable()->after('reopened_until');
      $table->string('reopen_reason', 255)->nullable()->after('reopened_by');
    });
  }

  public function down(): void
  {
    Schema::table('exams', function (Blueprint $table) {
      $table->dropColumn(['reopened_until', 'reopened_by', 'reopen_reason']);
    });
  }
};
