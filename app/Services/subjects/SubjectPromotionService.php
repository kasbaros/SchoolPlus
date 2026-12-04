<?php

namespace App\Services\subjects;

use App\Models\Classes;
use App\Models\Promotion;
use App\Models\Scopes\SchoolScope;
use App\Models\StudentSubject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps subject choices in step with promotions.
 *
 * S3 → S4 and S5 → S6 carry the student's active subjects into the new
 * academic year (the S6 lock follows from the class level). S4 → S5 copies
 * nothing: those students need a combination, and the assign page lists them.
 */
class SubjectPromotionService
{
  /** from level => to level that carries subjects over */
  public const CARRY = [13 => 14, 15 => 16];

  public function __construct(protected EnrolmentService $enrolment)
  {
  }

  /** Never lets a subject problem undo the promotion itself. */
  public function safelyHandle(Promotion $promotion): void
  {
    try {
      $this->handle($promotion);
    } catch (\Throwable $e) {
      Log::warning('Subject carry-over skipped for promotion', [
        'promotion_id' => $promotion->id,
        'student_id' => $promotion->student_id,
        'error' => $e->getMessage(),
      ]);
    }
  }

  /** @return int rows copied (or moved, when the year does not change) */
  public function handle(Promotion $promotion): int
  {
    $schoolId = (int) $promotion->school_id;
    $levels = Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereIn('id', [$promotion->from_class_id, $promotion->to_class_id])
      ->pluck('level', 'id');

    $from = (int) ($levels[$promotion->from_class_id] ?? 0);
    $to = (int) ($levels[$promotion->to_class_id] ?? 0);
    if ((self::CARRY[$from] ?? null) !== $to) {
      return 0;
    }

    $base = fn() => StudentSubject::withoutGlobalScope(SchoolScope::class)
      ->where('school_id', $schoolId)
      ->where('student_id', $promotion->student_id);

    // Already carried (or set up by hand) for the new class: leave it alone.
    if ($base()->active()->where('class_id', $promotion->to_class_id)->exists()) {
      return 0;
    }

    $fromYear = $base()->active()->where('class_id', $promotion->from_class_id)->max('academic_year')
      ?? $base()->active()->max('academic_year');
    if ($fromYear === null) {
      return 0; // never set up, nothing to carry
    }

    $toYear = $this->targetYear($promotion, $schoolId, (string) $fromYear);
    $rows = $base()->forYear($fromYear)->active()->get();

    // Same academic year (a mid-year move): the rows stay, they just follow the class.
    if ($toYear === (string) $fromYear) {
      return $base()->forYear($fromYear)->active()->update(['class_id' => $promotion->to_class_id]);
    }

    if ($base()->forYear($toYear)->exists()) {
      return 0; // already set up for the new year
    }

    $now = now();
    $userId = Auth::id();
    $insert = $rows->map(fn(StudentSubject $r) => [
      'school_id' => $schoolId,
      'student_id' => $promotion->student_id,
      'subject_id' => $r->subject_id,
      'class_id' => $promotion->to_class_id,
      'combination_id' => $r->combination_id,
      'academic_year' => $toYear,
      'source' => $r->source,
      'status' => 'active',
      'enrolled_at' => $now->toDateString(),
      'created_by' => $userId,
      'created_at' => $now,
      'updated_at' => $now,
    ])->all();

    DB::table('student_subjects')->insert($insert);

    return count($insert);
  }

  protected function targetYear(Promotion $promotion, int $schoolId, string $fromYear): string
  {
    if (filled($promotion->academic_year)) {
      return (string) $promotion->academic_year;
    }

    $current = $this->enrolment->currentYear($schoolId);
    if (is_numeric($current) && is_numeric($fromYear) && (int) $current > (int) $fromYear) {
      return $current;
    }

    return is_numeric($fromYear) ? (string) ((int) $fromYear + 1) : $current;
  }
}
