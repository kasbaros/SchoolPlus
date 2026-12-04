<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    Schema::table('teachers', function (Blueprint $table) {
      if (!Schema::hasColumn('teachers', 'school_id')) {
        $table->unsignedBigInteger('school_id')->after('id');
      }

      $indexExists = collect(DB::select("SHOW INDEXES FROM teachers WHERE Key_name = 'teachers_school_id_index'"))->isNotEmpty();
      if (!$indexExists) {
        $table->index('school_id');
      }

      $emailUniqueExists = collect(DB::select("SHOW INDEXES FROM teachers WHERE Key_name = 'teachers_email_unique'"))->isNotEmpty();
      if ($emailUniqueExists) {
        $table->dropUnique('teachers_email_unique');
      }

      $combinedUniqueExists = collect(DB::select("SHOW INDEXES FROM teachers WHERE Key_name = 'teachers_school_id_email_unique'"))->isNotEmpty();
      if (!$combinedUniqueExists) {
        $table->unique(['school_id', 'email']);
      }
    });
  }



  public function down(): void
  {
    Schema::table('teachers', function (Blueprint $table) {
      $combinedUniqueExists = collect(DB::select("SHOW INDEXES FROM teachers WHERE Key_name = 'teachers_school_id_email_unique'"))->isNotEmpty();
      if ($combinedUniqueExists) {
        $table->dropUnique(['school_id', 'email']);
      }

      $emailUniqueExists = collect(DB::select("SHOW INDEXES FROM teachers WHERE Key_name = 'teachers_email_unique'"))->isNotEmpty();
      if (!$emailUniqueExists) {
        $table->unique('email', 'teachers_email_unique');
      }

      $indexExists = collect(DB::select("SHOW INDEXES FROM teachers WHERE Key_name = 'teachers_school_id_index'"))->isNotEmpty();
      if ($indexExists) {
        $table->dropIndex(['school_id']);
      }

      if (Schema::hasColumn('teachers', 'school_id')) {
        $table->dropColumn('school_id');
      }
    });
  }
};
