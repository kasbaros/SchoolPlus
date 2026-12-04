<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    if (!Schema::hasColumn('result_summaries', 'uace_summary')) {
      Schema::table('result_summaries', function (Blueprint $table) {
        $table->string('uace_summary', 60)->nullable()->after('division');
      });
    }
  }

  public function down(): void
  {
    if (Schema::hasColumn('result_summaries', 'uace_summary')) {
      Schema::table('result_summaries', function (Blueprint $table) {
        $table->dropColumn('uace_summary');
      });
    }
  }
};
