<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Add department_id to subjects table
   * This creates the one-to-many relationship: Department has many Subjects
   */
  public function up(): void
  {
    Schema::table('subjects', function (Blueprint $table) {
      // Check if column exists before adding it
      if (!Schema::hasColumn('subjects', 'department_id')) {
        // Add department foreign key (nullable - subjects may not be assigned yet)
        $table->unsignedBigInteger('department_id')->nullable()->after('school_id');

        // Add foreign key constraint
        $table->foreign('department_id')
          ->references('id')
          ->on('departments')
          ->nullOnDelete(); // If department deleted, set to null
      }

      // Check if index exists before adding it
      if (!Schema::hasIndex('subjects', 'subjects_school_department_index')) {
        // Add index for queries
        $table->index(['school_id', 'department_id'], 'subjects_school_department_index');
      }
    });

    // Only run auto-assign if we just added the column
    if (!Schema::hasColumn('subjects', 'department_id')) {
      // Auto-assign subjects to departments based on their 'type' field
      // This is a best-effort migration to link existing subjects
      // type: science, humanities, language, practical, arts, religious, physical, vocational
      $this->autoAssignSubjectsToDepartments();
    }
  }

  /**
   * Attempt to auto-assign subjects to departments based on type
   */
  private function autoAssignSubjectsToDepartments(): void
  {
    $typeToNameMap = [
      'science' => ['Sciences', 'Science', 'Science Department'],
      'humanities' => ['Humanities', 'Humanities Department', 'Social Studies'],
      'language' => ['Languages', 'Language Department', 'Languages Department'],
      'practical' => ['Vocational Studies', 'Practical Studies', 'Technical'],
      'arts' => ['Arts & Design', 'Arts', 'Creative Arts'],
      'religious' => ['Religious Studies', 'Religious Education', 'Religion'],
      'physical' => ['Physical Education', 'PE', 'Sports'],
      'vocational' => ['Vocational Studies', 'Technical Studies', 'Vocational'],
    ];

    foreach ($typeToNameMap as $type => $possibleNames) {
      $namesPlaceholder = implode("','", $possibleNames);

      \Illuminate\Support\Facades\DB::statement("
                UPDATE subjects s
                INNER JOIN departments d ON d.school_id = s.school_id
                    AND d.name IN ('{$namesPlaceholder}')
                SET s.department_id = d.id
                WHERE s.type = '{$type}'
                  AND s.department_id IS NULL
            ");
    }
  }

  public function down(): void
  {
    Schema::table('subjects', function (Blueprint $table) {
      // Check if index exists before dropping
      if (Schema::hasIndex('subjects', 'subjects_school_department_index')) {
        // Drop index first
        $table->dropIndex('subjects_school_department_index');
      }

      // Check if foreign key exists
      if (Schema::hasColumn('subjects', 'department_id')) {
        // Check if foreign key constraint exists
        $sm = Schema::getConnection()->getDoctrineSchemaManager();
        $tableDetails = $sm->listTableDetails('subjects');
        if ($tableDetails->hasForeignKey('subjects_department_id_foreign')) {
          // Drop foreign key
          $table->dropForeign(['department_id']);
        }

        // Drop column
        $table->dropColumn('department_id');
      }
    });
  }
};
