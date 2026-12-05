<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flags for things the system set up on its own and a person still has to check:
 * terms whose dates were copied from last year, and fee structures carried over
 * from an earlier term without anyone looking at the amounts.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('terms', function (Blueprint $table) {
      $table->boolean('is_provisional')->default(false)->after('is_current');
    });
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->boolean('needs_review')->default(false)->after('amount');
    });
  }

  public function down(): void
  {
    Schema::table('terms', fn (Blueprint $table) => $table->dropColumn('is_provisional'));
    Schema::table('fees_structures', fn (Blueprint $table) => $table->dropColumn('needs_review'));
  }
};
