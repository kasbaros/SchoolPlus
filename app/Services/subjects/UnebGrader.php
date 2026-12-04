<?php

namespace App\Services\subjects;

/**
 * UNEB UACE award rules: each paper gets a grade 1–9 (D1 … F9), and the
 * paper grades combine into the subject letter.
 *
 * Principal subjects: A, B, C, D, E, O or F (A=6 … O=1, F=0 points).
 * Subsidiary subjects: O (pass, 1 point) when the paper grade is 1–6, else F.
 */
class UnebGrader
{
  public const PAPER_LABELS = [1 => 'D1', 2 => 'D2', 3 => 'C3', 4 => 'C4', 5 => 'C5', 6 => 'C6', 7 => 'P7', 8 => 'P8', 9 => 'F9'];

  public const POINTS = ['A' => 6, 'B' => 5, 'C' => 4, 'D' => 3, 'E' => 2, 'O' => 1, 'F' => 0];

  public const LABELS = [
    'A' => 'Principal pass A',
    'B' => 'Principal pass B',
    'C' => 'Principal pass C',
    'D' => 'Principal pass D',
    'E' => 'Principal pass E',
    'O' => 'Subsidiary pass',
    'F' => 'Fail',
  ];

  /** Paper grade 1–9 from a percentage score. */
  public static function paperGrade(float $percent): int
  {
    return match (true) {
      $percent >= 85 => 1,
      $percent >= 80 => 2,
      $percent >= 75 => 3,
      $percent >= 70 => 4,
      $percent >= 65 => 5,
      $percent >= 60 => 6,
      $percent >= 50 => 7,
      $percent >= 40 => 8,
      default => 9,
    };
  }

  public static function paperLabel(int $grade): string
  {
    return self::PAPER_LABELS[$grade] ?? '-';
  }

  /** Subsidiary subject: one paper grade, pass at C6 or better. */
  public static function subsidiaryGrade(int $paperGrade): string
  {
    return $paperGrade <= 6 ? 'O' : 'F';
  }

  /**
   * Principal subject letter from its paper grades (2 or more papers).
   *
   * @param int[] $grades paper grades 1–9
   */
  public static function principalGrade(array $grades, bool $science = false): string
  {
    $g = array_values(array_map('intval', $grades));
    sort($g);
    $n = count($g);

    if ($n === 0) {
      return 'F';
    }
    if ($n === 1) {
      // Single-paper principal: the paper grade maps straight to a letter.
      return [1 => 'A', 2 => 'A', 3 => 'B', 4 => 'C', 5 => 'D', 6 => 'E', 7 => 'O', 8 => 'O', 9 => 'F'][$g[0]];
    }

    return $n === 2 ? self::twoPapers($g) : self::manyPapers($g, $science);
  }

  /** @param int[] $g sorted ascending, two grades */
  protected static function twoPapers(array $g): string
  {
    [$best, $worst] = $g;

    // A: both distinctions. B–E: the worse paper decides (C3 → B … C6 → E).
    if ($worst <= 6) {
      return [1 => 'A', 2 => 'A', 3 => 'B', 4 => 'C', 5 => 'D', 6 => 'E'][$worst];
    }

    $sum = $best + $worst;
    if ($worst <= 8) {
      // A P7/P8 paper: sum up to 12 is E, up to 16 is O.
      return $sum <= 12 ? 'E' : 'O';
    }

    // One F9: a credit or better in the other paper, or a P7, still earns O.
    return $best <= 7 ? 'O' : 'F';
  }

  /** @param int[] $g sorted ascending, three or more grades */
  protected static function manyPapers(array $g, bool $science): string
  {
    $n = count($g);
    $worst = $g[$n - 1];
    $others = array_slice($g, 0, $n - 1);
    $maxOther = max($others);
    $nines = count(array_filter($g, fn($x) => $x === 9));

    // A–D: "at worst" one paper at the threshold, the rest strictly better.
    foreach (['A' => 3, 'B' => 4, 'C' => 5, 'D' => 6] as $letter => $t) {
      $restLimit = $letter === 'A' ? 2 : $t - 1;
      if ($worst <= $t && $maxOther <= $restLimit) {
        return $letter;
      }
    }

    // E: all credits (worse than D), one P7 with credits elsewhere, or one P8
    // with credits elsewhere and at most n-2 C6s among them.
    if ($worst <= 6) {
      return 'E';
    }
    if ($worst === 7 && $maxOther <= 6) {
      return 'E';
    }
    if ($worst === 8 && $maxOther <= 6) {
      $sixes = count(array_filter($others, fn($x) => $x === 6));
      if ($sixes <= $n - 2) {
        return 'E';
      }
    }

    // O and F.
    if ($nines === 0) {
      return 'O';
    }
    if ($nines === 1) {
      return 'O'; // the rest are P8 or better
    }
    if ($nines === 2) {
      $rest = array_values(array_filter($g, fn($x) => $x !== 9));
      if (max($rest) <= 7) {
        // 9, 9, 7 in a three-paper science subject is a fail.
        if ($science && $n === 3 && $rest[0] === 7) {
          return 'F';
        }
        return 'O';
      }
      return 'F';
    }

    return 'F';
  }

  /**
   * Grade a subject from its paper scores.
   *
   * @param array<int, float|null> $scores paper_no => score
   * @return array{complete:bool, grade:?string, points:?int, label:string, papers:array<int, array{score:float, grade:int, label:string}>}
   */
  public static function grade(array $scores, int $papersCount, bool $subsidiary, bool $science, float $maxScore = 100): array
  {
    $papers = [];
    foreach ($scores as $no => $score) {
      if ($score === null || $score === '') {
        continue;
      }
      $pct = $maxScore > 0 ? ((float) $score / $maxScore) * 100 : (float) $score;
      $grade = self::paperGrade($pct);
      $papers[(int) $no] = ['score' => (float) $score, 'grade' => $grade, 'label' => self::paperLabel($grade)];
    }
    ksort($papers);

    $entered = count($papers);
    if ($entered < $papersCount) {
      return [
        'complete' => false,
        'grade' => null,
        'points' => null,
        'label' => "{$entered} of {$papersCount} papers entered",
        'papers' => $papers,
      ];
    }

    $grades = array_column($papers, 'grade');
    if ($subsidiary) {
      $avg = array_sum(array_column($papers, 'score')) / max(1, $entered);
      $letter = self::subsidiaryGrade(self::paperGrade($maxScore > 0 ? $avg / $maxScore * 100 : $avg));
    } else {
      $letter = self::principalGrade($grades, $science);
    }

    $paperText = implode(', ', array_column($papers, 'label'));

    return [
      'complete' => true,
      'grade' => $letter,
      'points' => self::POINTS[$letter],
      'label' => self::LABELS[$letter] . ($paperText ? " ({$paperText})" : ''),
      'papers' => $papers,
    ];
  }
}
