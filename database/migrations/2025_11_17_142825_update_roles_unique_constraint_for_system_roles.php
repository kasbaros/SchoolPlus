<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    // First drop the old full unique constraint
    Schema::table('roles', function ($table) {
      if (Schema::hasIndex('roles', 'roles_name_guard_name_school_id_unique')) {
        $table->dropUnique('roles_name_guard_name_school_id_unique');
      }
    });

    // MySQL doesn't support partial indexes with WHERE clause
    // Instead, we'll use a regular unique index that includes school_id
    // This allows NULL values in school_id and ensures uniqueness
    DB::statement('
            CREATE UNIQUE INDEX roles_name_guard_name_school_id_unique
            ON roles (name, guard_name, school_id)
        ');
  }

  public function down()
  {
    // Drop the unique index
    DB::statement('DROP INDEX IF EXISTS roles_name_guard_name_school_id_unique ON roles');

    // Restore original full unique constraint
    Schema::table('roles', function ($table) {
      $table->unique(['name', 'guard_name', 'school_id'], 'roles_name_guard_name_school_id_unique');
    });
  }
};
