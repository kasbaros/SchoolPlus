<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Improve departments table structure:
   * - Add proper FK for head_of_department_id
   * - Add department code (if not exists)
   * - Convert status to boolean
   * - Add unique constraint for HOD (one teacher can only be HOD of one department per school)
   */
  public function up(): void
  {
    // Step 1: Add new columns (check if they exist first)
    Schema::table('departments', function (Blueprint $table) {
      // Add code column if it doesn't exist
      if (!Schema::hasColumn('departments', 'code')) {
        $table->string('code', 10)->nullable()->after('name');
      }

      // Add head_of_department_id if it doesn't exist
      if (!Schema::hasColumn('departments', 'head_of_department_id')) {
        $table->unsignedBigInteger('head_of_department_id')->nullable()->after('description');
      }
    });

    // Step 2: Add foreign key constraint (only if column exists and FK doesn't)
    if (Schema::hasColumn('departments', 'head_of_department_id')) {
      try {
        Schema::table('departments', function (Blueprint $table) {
          $table->foreign('head_of_department_id')
            ->references('id')
            ->on('teachers')
            ->nullOnDelete();
        });
      } catch (Exception $e) {
        // FK might already exist, continue
      }
    }

    // Step 3: Migrate existing data if old columns exist
    if (Schema::hasColumn('departments', 'head_of_department') || Schema::hasColumn('departments', 'teacher_id')) {
      DB::statement("
                UPDATE departments d
                SET head_of_department_id = (
                    SELECT t.id FROM teachers t
                    WHERE CONCAT(t.first_name, ' ', t.last_name) = d.head_of_department
                       OR d.teacher_id = CAST(t.id AS CHAR)
                    LIMIT 1
                )
                WHERE d.head_of_department_id IS NULL
                  AND (d.head_of_department IS NOT NULL OR d.teacher_id IS NOT NULL)
            ");
    }

    // Step 4: Add is_active column if it doesn't exist
    if (!Schema::hasColumn('departments', 'is_active')) {
      Schema::table('departments', function (Blueprint $table) {
        $table->boolean('is_active')->default(true)->after('status');
      });

      // Migrate status data
      if (Schema::hasColumn('departments', 'status')) {
        DB::statement("
                    UPDATE departments
                    SET is_active = CASE
                        WHEN status = 'active' OR status = '1' THEN 1
                        ELSE 0
                    END
                ");
      }
    }

    // Step 5: Drop old columns if they exist
    Schema::table('departments', function (Blueprint $table) {
      $columnsToDrop = [];
      if (Schema::hasColumn('departments', 'head_of_department')) {
        $columnsToDrop[] = 'head_of_department';
      }
      if (Schema::hasColumn('departments', 'teacher_id')) {
        $columnsToDrop[] = 'teacher_id';
      }
      if (Schema::hasColumn('departments', 'status')) {
        $columnsToDrop[] = 'status';
      }
      if (!empty($columnsToDrop)) {
        $table->dropColumn($columnsToDrop);
      }
    });

    // Step 6: Add unique constraint for HOD
    try {
      Schema::table('departments', function (Blueprint $table) {
        $table->unique(['school_id', 'head_of_department_id'], 'unique_hod_per_school');
      });
    } catch (Exception $e) {
      // Index might already exist
    }

    // Step 7: Add index for code
    try {
      Schema::table('departments', function (Blueprint $table) {
        $table->index(['school_id', 'code'], 'departments_school_code_index');
      });
    } catch (Exception $e) {
      // Index might already exist
    }
  }

  public function down(): void
  {
    // Drop indexes and constraints (safely)
    try {
      Schema::table('departments', function (Blueprint $table) {
        $table->dropUnique('unique_hod_per_school');
      });
    } catch (Exception $e) {
    }

    try {
      Schema::table('departments', function (Blueprint $table) {
        $table->dropIndex('departments_school_code_index');
      });
    } catch (Exception $e) {
    }

    // Drop foreign key (safely)
    try {
      Schema::table('departments', function (Blueprint $table) {
        $table->dropForeign(['head_of_department_id']);
      });
    } catch (Exception $e) {
    }

    // Re-add old columns if they don't exist
    Schema::table('departments', function (Blueprint $table) {
      if (!Schema::hasColumn('departments', 'head_of_department')) {
        $table->string('head_of_department')->nullable()->after('description');
      }
      if (!Schema::hasColumn('departments', 'teacher_id')) {
        $table->string('teacher_id')->nullable()->after('head_of_department');
      }
      if (!Schema::hasColumn('departments', 'status')) {
        $table->string('status')->default('active')->after('teacher_id');
      }
    });

    // Migrate data back if needed
    if (Schema::hasColumn('departments', 'head_of_department_id') && Schema::hasColumn('departments', 'head_of_department')) {
      DB::statement("
                UPDATE departments d
                SET head_of_department = (
                    SELECT CONCAT(t.first_name, ' ', t.last_name)
                    FROM teachers t
                    WHERE t.id = d.head_of_department_id
                ),
                status = CASE WHEN is_active = 1 THEN 'active' ELSE 'inactive' END
                WHERE d.head_of_department_id IS NOT NULL
            ");
    }

    // Drop new columns if they exist
    Schema::table('departments', function (Blueprint $table) {
      $columnsToDrop = [];
      if (Schema::hasColumn('departments', 'head_of_department_id')) {
        $columnsToDrop[] = 'head_of_department_id';
      }
      if (Schema::hasColumn('departments', 'is_active')) {
        $columnsToDrop[] = 'is_active';
      }
      // Note: We keep 'code' column as it may have been added separately
      if (!empty($columnsToDrop)) {
        $table->dropColumn($columnsToDrop);
      }
    });
  }
};
