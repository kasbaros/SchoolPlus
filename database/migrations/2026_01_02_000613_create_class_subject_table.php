<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Education level mapping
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
   * Run the migrations.
   */
  public function up(): void
  {
    // Create the pivot table
    Schema::create('class_subject', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
      $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
      $table->boolean('is_compulsory')->default(true);
      $table->unsignedTinyInteger('periods_per_week')->nullable();
      $table->string('stream', 50)->nullable();
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->boolean('is_active')->default(true);
      $table->timestamps();

      $table->unique(['class_id', 'subject_id'], 'class_subject_unique');
      $table->index(['school_id', 'class_id']);
      $table->index(['school_id', 'subject_id']);
      $table->index(['class_id', 'is_active']);
      $table->index(['class_id', 'stream']);
    });

    // Auto-assign subjects to existing classes
    $this->assignSubjectsToExistingClasses();
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('class_subject');
  }

  /**
   * Assign subjects to all existing classes based on education level
   */
  private function assignSubjectsToExistingClasses(): void
  {
    // Get all active classes grouped by school
    $classes = DB::table('classes')
      ->whereNull('deleted_at')
      ->where('active', true)
      ->get();

    if ($classes->isEmpty()) {
      Log::info('ClassSubject Migration: No existing classes to process');
      return;
    }

    $totalAssigned = 0;

    foreach ($classes as $class) {
      $educationLevel = $this->getEducationLevel($class->level);

      if (!$educationLevel) {
        continue;
      }

      // Get subjects for this school and education level
      $subjects = DB::table('subjects')
        ->where('school_id', $class->school_id)
        ->where('is_active', true)
        ->where(function ($q) use ($educationLevel) {
          $q->where('education_level', $educationLevel)
            ->orWhere('education_level', 'all');
        })
        ->get();

      if ($subjects->isEmpty()) {
        continue;
      }

      $insertData = [];
      $sortOrder = 0;
      $now = now();

      foreach ($subjects as $subject) {
        // Check applicable_levels if set
        $applicableLevels = $subject->applicable_levels ? json_decode($subject->applicable_levels, true) : null;
        if (!empty($applicableLevels) && !in_array($class->level, $applicableLevels)) {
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
        DB::table('class_subject')->insert($insertData);
        $totalAssigned += count($insertData);
      }
    }

    Log::info("ClassSubject Migration: Assigned {$totalAssigned} subject-class relationships");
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
  private function determineStream(object $subject, string $educationLevel): ?string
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
};
