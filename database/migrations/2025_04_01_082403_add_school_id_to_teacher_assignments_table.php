<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    $hasColumn = Schema::hasColumn('teacher_assignments', 'school_id');
    $hasIndex = false;

    try {
      $hasIndex = collect(DB::select("SHOW INDEXES FROM teacher_assignments WHERE Key_name = 'teacher_assignments_school_id_index'"))->isNotEmpty();
    } catch (Exception $e) {
      return;
    }

    if ($hasColumn && $hasIndex) {
      return;
    }

    if (!$hasColumn) {
      Schema::table('teacher_assignments', function (Blueprint $table) {
        $table->unsignedBigInteger('school_id')->after('id');
      });
    }

    if (!$hasIndex) {
      try {
        DB::statement('DROP INDEX teacher_assignments_school_id_index ON teacher_assignments');
      } catch (Exception $e) {
      }

      Schema::table('teacher_assignments', function (Blueprint $table) {
        $table->index('school_id');
      });
    }
  }



  public function down(): void
  {
    $hasColumn = Schema::hasColumn('teacher_assignments', 'school_id');

    if (!$hasColumn) {
      return;
    }

    try {
      Schema::table('teacher_assignments', function (Blueprint $table) {
        $table->dropIndex(['school_id']);
      });
    } catch (Exception $e) {
    }

    Schema::table('teacher_assignments', function (Blueprint $table) {
      $table->dropColumn('school_id');
    });
  }
};
