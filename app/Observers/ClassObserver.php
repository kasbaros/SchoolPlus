<?php

namespace App\Observers;

use App\Models\Classes;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClassObserver
{
  /**
   * Education level mapping based on class level
   */
  private const EDUCATION_LEVELS = [
    'nursery' => [1, 2, 3],
    'primary' => [4, 5, 6, 7, 8, 9, 10],
    'o_level' => [11, 12, 13, 14],
    'a_level' => [15, 16],
  ];

  /**
   * Default periods per week by category
   */
  private const DEFAULT_PERIODS = [
    'core' => 6,
    'compulsory' => 5,
    'learning_area' => 5,
    'elective' => 4,
  ];

  /**
   * Handle the Classes "created" event.
   * Auto-assign subjects based on education level.
   */
  public function created(Classes $class): void
  {
    $this->assignSubjectsToClass($class);
  }

  /**
   * Assign subjects to a class based on its education level
   */
  private function assignSubjectsToClass(Classes $class): void
  {
    // Check if class_subject table exists (might not during initial migrations)
    if (!$this->tableExists('class_subject')) {
      return;
    }

    $educationLevel = $this->getEducationLevel($class->level);

    if (!$educationLevel) {
      Log::warning("ClassObserver: Unknown level {$class->level} for class {$class->id}");
      return;
    }

    // Get applicable subjects for this school and education level
    $subjects = Subject::withoutGlobalScopes()
      ->where('school_id', $class->school_id)
      ->where('is_active', true)
      ->where(function ($q) use ($educationLevel) {
        $q->where('education_level', $educationLevel)
          ->orWhere('education_level', 'all');
      })
      ->get();

    if ($subjects->isEmpty()) {
      Log::info("ClassObserver: No subjects found for school {$class->school_id}, level {$educationLevel}");
      return;
    }

    $insertData = [];
    $sortOrder = 0;
    $now = now();

    foreach ($subjects as $subject) {
      // Check applicable_levels if set
      if (!empty($subject->applicable_levels) && !in_array($class->level, $subject->applicable_levels)) {
        continue;
      }

      $sortOrder++;
      $isCompulsory = in_array($subject->category, ['compulsory', 'core', 'learning_area']);

      $insertData[] = [
        'school_id' => $class->school_id,
        'class_id' => $class->id,
        'subject_id' => $subject->id,
        'is_compulsory' => $isCompulsory,
        'periods_per_week' => self::DEFAULT_PERIODS[$subject->category] ?? 4,
        'stream' => $this->determineStream($subject, $educationLevel),
        'sort_order' => $sortOrder,
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
      ];
    }

    if (!empty($insertData)) {
      // Use insertOrIgnore to avoid duplicates
      DB::table('class_subject')->insertOrIgnore($insertData);

      Log::info("ClassObserver: Assigned " . count($insertData) . " subjects to class {$class->id}");
    }
  }

  /**
   * Check if a table exists
   */
  private function tableExists(string $table): bool
  {
    return DB::getSchemaBuilder()->hasTable($table);
  }

  /**
   * Get education level from class level
   */
  private function getEducationLevel(int $classLevel): ?string
  {
    foreach (self::EDUCATION_LEVELS as $level => $classLevels) {
      if (in_array($classLevel, $classLevels)) {
        return $level;
      }
    }
    return null;
  }

  /**
   * Determine stream for A-Level subjects
   */
  private function determineStream(Subject $subject, string $educationLevel): ?string
  {
    if ($educationLevel !== 'a_level' || !$subject->is_principal) {
      return null;
    }

    if ($subject->type === 'science') {
      return 'Science';
    }

    if (in_array($subject->type, ['humanities', 'language', 'arts', 'religious'])) {
      return 'Arts';
    }

    return null;
  }

  /**
   * Handle the Classes "updated" event.
   * Re-assign subjects if the level changed.
   */
  public function updated(Classes $class): void
  {
    // Only re-assign if the level changed
    if ($class->wasChanged('level')) {
      // Remove old assignments and create new ones
      DB::table('class_subject')->where('class_id', $class->id)->delete();
      $this->assignSubjectsToClass($class);
    }
  }
}
