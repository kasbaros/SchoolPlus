<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A teacher's main subject stays in subject_specialization; the other subjects
 * they also teach are kept here as a list of subject names.
 */
return new class extends Migration {
  public function up(): void
  {
    if (!Schema::hasColumn('teachers', 'other_subjects')) {
      Schema::table('teachers', function (Blueprint $table) {
        $table->json('other_subjects')->nullable()->after('subject_specialization');
      });
    }
  }

  public function down(): void
  {
    if (Schema::hasColumn('teachers', 'other_subjects')) {
      Schema::table('teachers', function (Blueprint $table) {
        $table->dropColumn('other_subjects');
      });
    }
  }
};
