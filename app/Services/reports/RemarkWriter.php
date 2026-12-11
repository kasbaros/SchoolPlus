<?php

namespace App\Services\reports;

/**
 * Suggested comments for a learner's term report, from how the term went.
 * Teachers can keep, edit or replace them; nothing here is saved by itself.
 */
class RemarkWriter
{
  /** Bands from strongest (0) to weakest (4). */
  private const CLASS_TEACHER = [
    '%s has done excellent work this term. Keep it up.',
    'Very good work, %s. Keep aiming higher.',
    'Good effort, %s. With more practice you can do even better.',
    '%s is making progress but needs more effort and practice.',
    '%s needs a lot more effort. Let us work together to improve next term.',
  ];

  private const HEAD_TEACHER = [
    'Excellent results. Keep it up.',
    'Very good results. Aim even higher.',
    'Good results. There is room to improve.',
    'Fair results. More effort is needed.',
    'Results are below expectations. Work harder next term.',
  ];

  public static function band(string $level, array $card): ?int
  {
    return match ($level) {
      'o_level' => self::fromLetter($card['overall']['grade'] ?? null, ['A', 'B', 'C', 'D', 'E']),
      'a_level' => self::fromPoints($card['overall']['points'] ?? null, $card['overall']['max_points'] ?? 20),
      'primary' => self::fromDivision($card['overall']['division'] ?? null),
      default => null,
    };
  }

  public static function suggest(string $level, array $card, string $firstName): array
  {
    $band = self::band($level, $card);
    if ($band === null) {
      return ['class' => '', 'head' => ''];
    }

    return [
      'class' => sprintf(self::CLASS_TEACHER[$band], $firstName ?: 'This learner'),
      'head' => self::HEAD_TEACHER[$band],
    ];
  }

  private static function fromLetter(?string $grade, array $order): ?int
  {
    $i = $grade !== null ? array_search($grade, $order, true) : false;

    return $i === false ? null : $i;
  }

  private static function fromPoints(?float $points, float $max): ?int
  {
    if ($points === null || $max <= 0) {
      return null;
    }
    $share = $points / $max;

    return match (true) {
      $share >= .8 => 0,
      $share >= .6 => 1,
      $share >= .4 => 2,
      $share >= .2 => 3,
      default => 4,
    };
  }

  private static function fromDivision(?string $division): ?int
  {
    return match ($division) {
      'Division 1' => 0,
      'Division 2' => 1,
      'Division 3' => 2,
      'Division 4' => 3,
      'Ungraded' => 4,
      default => null,
    };
  }
}
