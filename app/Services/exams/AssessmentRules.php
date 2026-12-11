<?php

namespace App\Services\exams;

/**
 * Which kinds of assessment each level of a Ugandan school uses.
 *
 * - O-level (S1–S4) follows the competence-based lower secondary curriculum:
 *   activities of integration and project work through the year (the school's
 *   20% to UNEB), an optional school end-of-term/year assessment, and the UNEB
 *   end-of-cycle exam (80%). No beginning-of-term or mid-term exams.
 * - A-level and primary still sit exams (BOT, mid-term, EOT, mocks), so they
 *   keep them until their own reforms (planned for 2028).
 *
 * When a curriculum changes, change the lists here; forms, validation and the
 * term report all read from this class.
 */
class AssessmentRules
{
  /** Every assessment kind: label, icon, and what it feeds on the O-level term report. */
  public const TYPES = [
    // O-level, competence-based
    'activity_of_integration' => ['label' => 'Activity of integration (A1, A2…)', 'icon' => 'bx-extension', 'part' => 'ca'],
    'project_work' => ['label' => 'Project work', 'icon' => 'bx-bulb', 'part' => 'project'],
    'term_assessment' => ['label' => 'End-of-term exam', 'icon' => 'bx-stop-circle', 'part' => 'exam'],
    // Exam-based levels
    'bot' => ['label' => 'Beginning of Term', 'icon' => 'bx-play-circle', 'part' => null],
    'mid_term' => ['label' => 'Mid-Term', 'icon' => 'bx-time-five', 'part' => null],
    'eot' => ['label' => 'End of Term', 'icon' => 'bx-stop-circle', 'part' => null],
    'assessment' => ['label' => 'Continuous Assessment', 'icon' => 'bx-clipboard', 'part' => 'ca'],
    'mock' => ['label' => 'Mock Exam', 'icon' => 'bx-test-tube', 'part' => 'exam'],
    'ple' => ['label' => 'PLE (Primary Leaving)', 'icon' => 'bx-medal', 'part' => null],
    'uce' => ['label' => 'UCE (O-Level National)', 'icon' => 'bx-award', 'part' => null],
    'uace' => ['label' => 'UACE (A-Level National)', 'icon' => 'bx-trophy', 'part' => null],
    'other' => ['label' => 'Other', 'icon' => 'bx-file', 'part' => null],
  ];

  /** The kinds each education level may create, in the order forms list them. */
  public const LEVEL_TYPES = [
    'nursery' => ['bot', 'mid_term', 'eot', 'assessment', 'other'],
    'primary' => ['bot', 'mid_term', 'eot', 'assessment', 'mock', 'ple', 'other'],
    // Project work is one integrated project per learner, tracked on the
    // Projects page rather than as an exam per subject.
    'o_level' => ['activity_of_integration', 'term_assessment', 'mock', 'uce'],
    'a_level' => ['bot', 'mid_term', 'eot', 'assessment', 'mock', 'uace', 'other'],
  ];

  /**
   * Kinds limited to some classes of a level, by class level number
   * (11–14 = S1–S4, 15–16 = S5–S6, 10 = P7).
   */
  public const CLASS_LIMITS = [
    'o_level' => [
      'mock' => [14],
      'uce' => [14],
    ],
    'a_level' => [
      'mock' => [16],
      'uace' => [16],
    ],
    'primary' => [
      'mock' => [10],
      'ple' => [10],
    ],
  ];

  /** Old kinds that no longer apply at a level, and what they become. */
  public const REPLACED = [
    'o_level' => [
      'bot' => 'activity_of_integration',
      'mid_term' => 'activity_of_integration',
      'assessment' => 'activity_of_integration',
      'eot' => 'term_assessment',
      'other' => 'activity_of_integration',
      'project_work' => 'activity_of_integration',
    ],
  ];

  public static function label(?string $type): string
  {
    return self::TYPES[$type]['label'] ?? 'Unknown';
  }

  public static function icon(?string $type): string
  {
    return self::TYPES[$type]['icon'] ?? 'bx-file';
  }

  /** ca, project or exam for the O-level term report; null when it isn't counted there. */
  public static function part(?string $type): ?string
  {
    return self::TYPES[$type]['part'] ?? null;
  }

  public static function levelForClassLevel(?int $level): ?string
  {
    return match (true) {
      $level === null => null,
      $level >= 1 && $level <= 3 => 'nursery',
      $level >= 4 && $level <= 10 => 'primary',
      $level >= 11 && $level <= 14 => 'o_level',
      $level >= 15 && $level <= 16 => 'a_level',
      default => null,
    };
  }

  /** @return string[] */
  public static function typesForLevel(string $level): array
  {
    if ($level === 'all') {
      // Only kinds every level shares.
      return array_values(array_intersect(...array_values(self::LEVEL_TYPES)));
    }
    return self::LEVEL_TYPES[$level] ?? [];
  }

  public static function allows(string $level, string $type): bool
  {
    return in_array($type, self::typesForLevel($level), true);
  }

  /** Whether a class (by level number) may take this kind of assessment. */
  public static function allowsForClass(int $classLevel, string $type): bool
  {
    $level = self::levelForClassLevel($classLevel);
    if (!$level || !self::allows($level, $type)) {
      return false;
    }
    $only = self::CLASS_LIMITS[$level][$type] ?? null;
    return $only === null || in_array($classLevel, $only, true);
  }

  /** The class level numbers that may take a kind at a level, or null for all of them. */
  public static function classLimit(string $level, string $type): ?array
  {
    return self::CLASS_LIMITS[$level][$type] ?? null;
  }

  /** Levels that report by competence (A–E per subject, no positions). */
  public static function isCompetenceBased(?string $level): bool
  {
    return $level === 'o_level';
  }

  /**
   * Every kind with the levels that use it and any class limits, for the
   * exam form's JavaScript.
   */
  public static function forForm(): array
  {
    $out = [];
    foreach (self::TYPES as $key => $info) {
      $levels = array_keys(array_filter(self::LEVEL_TYPES, fn($types) => in_array($key, $types, true)));
      if (!$levels) {
        continue;
      }
      $limits = [];
      foreach ($levels as $level) {
        if ($only = self::classLimit($level, $key)) {
          $limits[$level] = $only;
        }
      }
      $out[$key] = ['label' => $info['label'], 'levels' => $levels, 'class_limits' => (object) $limits];
    }
    return $out;
  }

  /** Kinds used by any of a school's levels: key => label. */
  public static function forSchool(array $levels): array
  {
    $keys = [];
    foreach ($levels as $level) {
      $keys = array_merge($keys, self::typesForLevel($level));
    }
    $keys = array_unique($keys);
    return collect(self::TYPES)
      ->only($keys)
      ->map(fn($info) => $info['label'])
      ->all();
  }

  /** Kinds a class sits once per term: the sections' term exams and mocks (plus O-level's end-of-term exam). */
  public static function oncePerTerm(): array
  {
    $types = ['mock', 'term_assessment'];
    foreach (config('assessment.sections', []) as $c) {
      $types = array_merge($types, array_column(array_merge($c['term_exams'] ?? [], $c['optional'] ?? []), 'type'));
    }
    return array_values(array_unique($types));
  }

  /** Weights for the O-level term report, from config/assessment.php. */
  public static function oLevelWeights(): array
  {
    $ca = (float) config('assessment.o_level.ca_weight', 20);
    $exam = (float) config('assessment.o_level.exam_weight', 80);
    $sum = $ca + $exam ?: 100;
    return ['ca' => $ca / $sum, 'exam' => $exam / $sum, 'ca_pct' => $ca, 'exam_pct' => $exam];
  }

  /** What a 1–3 topic score means. */
  public static function topicLabel(?int $score): ?string
  {
    return config('assessment.o_level.topic_scores')[$score] ?? null;
  }

  /** The band a topic average falls in (Basic / Moderate / Outstanding). */
  public static function topicBand(?float $average): ?string
  {
    if ($average === null) {
      return null;
    }
    foreach (config('assessment.o_level.topic_bands', []) as $band) {
      if (round($average, 2) >= $band['min']) {
        return $band['label'];
      }
    }
    return null;
  }

  /**
   * UNEB lower-secondary format. Activities of integration (A1, A2, A3 …) are
   * scored straight onto 0.9–3.0 per subject; their average ÷ 3 × 20 is the
   * 20% continuous assessment. The end-of-term exam is marked out of 100 (or
   * what the school sets) and counts 80%. Only the 100% total gets A–E.
   */
  public const ACTIVITY_MAX = 3.0;

  /** Whether an exam is an O-level activity of integration (scored 0.9–3.0). */
  public static function isActivity(?string $level, ?string $type): bool
  {
    return $level === 'o_level' && $type === 'activity_of_integration';
  }

  /** The share of the O-level term result an assessment kind carries (20 or 80), or null. */
  public static function oLevelShare(?string $type): ?float
  {
    $w = self::oLevelWeights();
    return match (self::part($type)) {
      'ca' => $w['ca_pct'],
      'exam' => $w['exam_pct'],
      default => null,
    };
  }

  /**
   * Fill in what the UNEB format fixes for an O-level exam: activities are out
   * of 3 and named A1, A2 … within the term; the end-of-term exam carries 80%.
   */
  public static function applyFormat(array $data, int $schoolId, ?int $examId = null): array
  {
    if (($data['education_level'] ?? null) !== 'o_level') {
      return $data;
    }
    $share = self::oLevelShare($data['type'] ?? null);
    if ($share !== null) {
      $data['weight'] = $share;
    }
    if (self::isActivity('o_level', $data['type'] ?? null)) {
      $data['max_score'] = self::ACTIVITY_MAX;
      $data['pass_score'] = 0;
      if (blank($data['name'] ?? null)) {
        $data['name'] = self::nextActivityName($schoolId, $data['term_id'] ?? null, $examId);
      }
    }
    return $data;
  }

  /** "A1", "A2" … the next free activity name in the term. */
  public static function nextActivityName(int $schoolId, $termId, ?int $exceptId = null): string
  {
    $used = \App\Models\Exam::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('education_level', 'o_level')
      ->where('type', 'activity_of_integration')
      ->when($termId, fn($q) => $q->where('term_id', $termId))
      ->when($exceptId, fn($q) => $q->whereKeyNot($exceptId))
      ->pluck('name')
      ->map(fn($n) => strtoupper(trim((string) $n)))
      ->all();
    $n = 1;
    while (in_array('A' . $n, $used, true)) {
      $n++;
    }
    return 'A' . $n;
  }

  /** Basic / Moderate / Outstanding for a 0.9–3.0 activity score. */
  public static function activityDescriptor(?float $score): ?string
  {
    return self::topicBand($score);
  }

  /** 1, 2 or 3 from a term's type ("1st Term", "2nd", ...). */
  public static function termNumber(?string $termType): int
  {
    preg_match('/[1-3]/', (string) $termType, $m);
    return (int) ($m[0] ?? 1);
  }
}
