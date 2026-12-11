<?php

namespace App\Services\exams;

use App\Models\School;

/**
 * How a term's exams make the term mark for the exam-based sections
 * (nursery, primary, A-level): percent by kind of exam. Defaults come from
 * config('assessment.sections.*.weights'); a school's own choice is kept in
 * schools.report_card_settings['exam_weights'].
 */
class ExamWeights
{
  /** Sections whose weights a school may set. */
  public static function sections(): array
  {
    return array_keys(array_filter(config('assessment.sections', []), fn($c) => isset($c['weights'])));
  }

  /** The kinds a section's weights cover, in order: the term exams, then the rest of its kinds. */
  public static function kinds(string $level): array
  {
    $standard = array_column(config("assessment.sections.$level.term_exams", []), 'type');
    $all = array_diff(AssessmentRules::typesForLevel($level), ['ple', 'uace', 'mock', 'other']);
    return array_values(array_unique(array_merge($standard, $all)));
  }

  /** The school's weights for a section: kind => percent (0–100). */
  public static function for(?School $school, string $level): array
  {
    $defaults = config("assessment.sections.$level.weights", []);
    $out = [];
    foreach (self::kinds($level) as $kind) {
      $out[$kind] = (float) ($defaults[$kind] ?? 0);
    }

    $settings = is_array($school?->report_card_settings) ? $school->report_card_settings : [];
    $saved = $settings['exam_weights'][$level] ?? null;
    if (is_array($saved)) {
      foreach ($out as $kind => $v) {
        $out[$kind] = max(0, min(100, (float) ($saved[$kind] ?? 0)));
      }
    } elseif ($level === 'primary' && ($settings['primary_final'] ?? null) === 'average') {
      // The old "average of the term's exams" choice: the three term exams count equally.
      foreach (array_column(config('assessment.sections.primary.term_exams', []), 'type') as $kind) {
        $out[$kind] = round(100 / 3, 2);
      }
    }

    return $out;
  }

  /** Every section's weights for a school. */
  public static function all(?School $school): array
  {
    $out = [];
    foreach (self::sections() as $level) {
      $out[$level] = self::for($school, $level);
    }
    return $out;
  }

  /**
   * Save a section's weights. Returns null, or what's wrong: they must be
   * whole-number percents adding up to 100.
   */
  public static function save(School $school, string $level, array $input): ?string
  {
    if (!in_array($level, self::sections(), true)) {
      return 'That section has no exam weights.';
    }
    $clean = [];
    foreach (self::kinds($level) as $kind) {
      $v = $input[$kind] ?? 0;
      if (!is_numeric($v) || $v < 0 || $v > 100) {
        return 'Each weight must be between 0 and 100.';
      }
      $clean[$kind] = round((float) $v, 2);
    }
    if (abs(array_sum($clean) - 100) > 0.01) {
      return 'The weights add up to ' . rtrim(rtrim(number_format(array_sum($clean), 2), '0'), '.') . '%. Make them add up to 100%.';
    }

    $settings = is_array($school->report_card_settings) ? $school->report_card_settings : [];
    $settings['exam_weights'][$level] = $clean;
    $school->forceFill(['report_card_settings' => $settings])->save();

    return null;
  }

  /**
   * Combine one subject's marks (percent by exam) into the term mark.
   *
   * @param array<int, float|null> $pctByExam exam id => percent
   * @param array<int, string> $typeByExam exam id => kind
   * @param int[] $order exam ids, earliest first
   */
  public static function combine(array $pctByExam, array $typeByExam, array $weights, array $order): ?float
  {
    $sum = 0.0;
    $w = 0.0;
    // Several exams of one kind (rare) share that kind's weight.
    $perKind = [];
    foreach ($pctByExam as $id => $pct) {
      if ($pct !== null) {
        $perKind[$typeByExam[$id] ?? ''][] = $pct;
      }
    }
    foreach ($perKind as $kind => $list) {
      $weight = (float) ($weights[$kind] ?? 0);
      if ($weight > 0) {
        $sum += $weight * array_sum($list) / count($list);
        $w += $weight;
      }
    }
    if ($w > 0) {
      return $sum / $w;
    }
    // Nothing weighted sat yet: the latest exam stands in.
    foreach (array_reverse($order) as $id) {
      if (($pctByExam[$id] ?? null) !== null) {
        return (float) $pctByExam[$id];
      }
    }
    return null;
  }

  /** "End of term 70% + Mid-term 30%" for the card's key. */
  public static function describe(array $weights): string
  {
    $parts = [];
    foreach ($weights as $kind => $pct) {
      if ($pct > 0) {
        $parts[] = AssessmentRules::label($kind) . ' ' . rtrim(rtrim(number_format($pct, 2), '0'), '.') . '%';
      }
    }
    return $parts ? implode(' + ', $parts) : 'the latest exam';
  }
}
