<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional per-term charge on a subject or a combination. Used only for the
 * "expected subject charges" preview; nothing is billed from these yet.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('subjects', function (Blueprint $table) {
      $table->decimal('fee_per_term', 12, 2)->nullable()->after('pass_score');
    });
    Schema::table('subject_combinations', function (Blueprint $table) {
      $table->decimal('fee_per_term', 12, 2)->nullable()->after('capacity');
    });
  }

  public function down(): void
  {
    Schema::table('subjects', fn(Blueprint $table) => $table->dropColumn('fee_per_term'));
    Schema::table('subject_combinations', fn(Blueprint $table) => $table->dropColumn('fee_per_term'));
  }
};
