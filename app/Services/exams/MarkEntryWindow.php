<?php

namespace App\Services\exams;

use App\Models\Exam;
use App\Models\Term;
use Illuminate\Support\Carbon;

/**
 * When marks can be entered for an exam.
 *
 * - Released results are final: unpublish them to change marks.
 * - Nothing before the exam's start date.
 * - A term's exams close when the next term starts (30 days after the term
 *   ends when there's no next term). An admin can reopen one exam for
 *   REOPEN_DAYS; that overrides only this rule.
 */
class MarkEntryWindow
{
  public const REOPEN_DAYS = 7;
  public const NO_NEXT_TERM_DAYS = 30;

  /** @var array<int, ?Carbon> */
  private static array $closeAt = [];

  /**
   * @return array{open: bool, code: string, message: string, closes_at: ?Carbon, reopened_until: ?Carbon}
   */
  public function state(Exam $exam): array
  {
    $out = fn(bool $open, string $code, string $message, ?Carbon $closes = null, ?Carbon $reopened = null) =>
      ['open' => $open, 'code' => $code, 'message' => $message, 'closes_at' => $closes, 'reopened_until' => $reopened];

    if ($exam->is_published || $exam->status === 'results_released') {
      return $out(false, 'released', 'Results for ' . $exam->name . ' are released, so marks can\'t change. Unpublish them first.');
    }
    if ($exam->start_date && $exam->start_date->copy()->startOfDay()->isFuture()) {
      return $out(false, 'not_started', $exam->name . ' starts on ' . $exam->start_date->format('j M Y') . '. Marks open then.');
    }

    $closes = $this->closesAt($exam);
    if (!$closes || $closes->isFuture()) {
      return $out(true, 'open', '', $closes);
    }

    $until = $exam->reopened_until ? Carbon::parse($exam->reopened_until) : null;
    if ($until && $until->isFuture()) {
      return $out(true, 'reopened', $exam->name . ' was reopened until ' . $until->format('j M Y, H:i') . '.', $closes, $until);
    }

    return $out(false, 'closed', $this->closedMessage($exam, $closes), $closes);
  }

  public function isOpen(Exam $exam): bool
  {
    return $this->state($exam)['open'];
  }

  /** Null when open, else why not. */
  public function problem(Exam $exam): ?string
  {
    $s = $this->state($exam);
    return $s['open'] ? null : $s['message'];
  }

  /** Whether the term itself is closed (no reopen applies to a whole term). */
  public function termClosed(?Term $term): bool
  {
    $at = $term ? $this->termClosesAt($term) : null;
    return $at !== null && !$at->isFuture();
  }

  /** When the exam's term stops taking marks. */
  public function closesAt(Exam $exam): ?Carbon
  {
    if ($exam->term_id) {
      $term = $exam->relationLoaded('term') ? $exam->term : Term::withoutGlobalScopes()->find($exam->term_id);
      if ($term) {
        return $this->termClosesAt($term);
      }
    }
    return $exam->end_date ? $exam->end_date->copy()->addDays(self::NO_NEXT_TERM_DAYS)->endOfDay() : null;
  }

  public function termClosesAt(Term $term): ?Carbon
  {
    if (array_key_exists($term->id, self::$closeAt)) {
      return self::$closeAt[$term->id];
    }
    $at = null;
    if ($term->start_date) {
      $next = Term::withoutGlobalScopes()
        ->where('school_id', $term->school_id)
        ->where('start_date', '>', $term->start_date)
        ->orderBy('start_date')
        ->value('start_date');
      if ($next) {
        $at = Carbon::parse($next)->startOfDay();
      } elseif ($term->end_date) {
        $at = Carbon::parse($term->end_date)->addDays(self::NO_NEXT_TERM_DAYS)->endOfDay();
      }
    }
    return self::$closeAt[$term->id] = $at;
  }

  private function closedMessage(Exam $exam, Carbon $closes): string
  {
    $term = $exam->term ? trim($exam->term->type . ' ' . $exam->term->academic_year) : 'its term';
    return 'Marks for ' . $exam->name . ' (' . $term . ') closed on ' . $closes->format('j M Y') . '. An admin can reopen it for ' . self::REOPEN_DAYS . ' days.';
  }
}
