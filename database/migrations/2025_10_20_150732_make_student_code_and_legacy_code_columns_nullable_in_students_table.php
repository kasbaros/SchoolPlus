<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    // Step 1: Find all foreign keys referencing student_code
    $foreignKeys = $this->getForeignKeys();

    // Step 2: Drop all foreign key constraints
    foreach ($foreignKeys as $fk) {
      Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
        $table->dropForeign($fk['constraint_name']);
      });
    }

    // Step 3: Modify the student_code column to be nullable
    Schema::table('students', function (Blueprint $table) {
      $table->string('student_code', 191)->nullable()->change();
    });

    // Step 4: Add or modify legacy_code column
    Schema::table('students', function (Blueprint $table) {
      if (!Schema::hasColumn('students', 'legacy_code')) {
        $table->string('legacy_code', 191)->nullable()->after('student_code');
      } else {
        $table->string('legacy_code', 191)->nullable()->change();
      }
    });

    // Step 5: Drop the old unique constraint on student_code if it exists
    try {
      Schema::table('students', function (Blueprint $table) {
        $table->dropUnique(['student_code']);
      });
    } catch (Exception $e) {
      // Unique constraint might not exist or have different name
    }

    // Step 6: Create new unique indexes (allowing NULL values)
    Schema::table('students', function (Blueprint $table) {
      // Create unique index on student_code (allows multiple NULLs)
      $table->unique('student_code', 'students_student_code_unique');
      // Create unique index on legacy_code (allows multiple NULLs)
      $table->unique('legacy_code', 'students_legacy_code_unique');
    });

    // Step 7: Recreate foreign key constraints
    foreach ($foreignKeys as $fk) {
      Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
        $table->foreign($fk['column'])
          ->references('student_code')
          ->on('students')
          ->onDelete($fk['on_delete'])
          ->onUpdate($fk['on_update']);
      });
    }
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    // Step 1: Find all foreign keys referencing student_code
    $foreignKeys = $this->getForeignKeys();

    // Step 2: Drop all foreign key constraints
    foreach ($foreignKeys as $fk) {
      Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
        $table->dropForeign($fk['constraint_name']);
      });
    }

    // Step 3: Drop the unique constraints
    Schema::table('students', function (Blueprint $table) {
      $table->dropUnique('students_student_code_unique');
      $table->dropUnique('students_legacy_code_unique');
    });

    // Step 4: Revert student_code to NOT NULL
    // WARNING: This will fail if there are NULL values!
    Schema::table('students', function (Blueprint $table) {
      $table->string('student_code', 191)->nullable(false)->change();
    });

    // Step 5: Recreate unique constraint on student_code
    Schema::table('students', function (Blueprint $table) {
      $table->unique('student_code');
    });

    // Step 6: Recreate foreign key constraints
    foreach ($foreignKeys as $fk) {
      Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
        $table->foreign($fk['column'])
          ->references('student_code')
          ->on('students')
          ->onDelete($fk['on_delete'])
          ->onUpdate($fk['on_update']);
      });
    }
  }

  /**
   * Get all foreign keys that reference student_code
   */
  private function getForeignKeys(): array
  {
    $database = DB::connection()->getDatabaseName();

    $foreignKeys = DB::select("
            SELECT
                kcu.TABLE_NAME as `table`,
                kcu.CONSTRAINT_NAME as constraint_name,
                kcu.COLUMN_NAME as `column`,
                kcu.REFERENCED_TABLE_NAME as referenced_table,
                kcu.REFERENCED_COLUMN_NAME as referenced_column,
                rc.DELETE_RULE as on_delete,
                rc.UPDATE_RULE as on_update
            FROM information_schema.KEY_COLUMN_USAGE kcu
            LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
                ON kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
                AND kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
            WHERE kcu.REFERENCED_TABLE_SCHEMA = ?
                AND kcu.REFERENCED_TABLE_NAME = 'students'
                AND kcu.REFERENCED_COLUMN_NAME = 'student_code'
        ", [$database]);

    return array_map(function ($fk) {
      return [
        'table' => $fk->table,
        'constraint_name' => $fk->constraint_name,
        'column' => $fk->column,
        'referenced_table' => $fk->referenced_table,
        'referenced_column' => $fk->referenced_column,
        'on_delete' => strtolower($fk->on_delete ?? 'restrict'),
        'on_update' => strtolower($fk->on_update ?? 'restrict'),
      ];
    }, $foreignKeys);
  }
};
