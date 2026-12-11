<?php

namespace App\Services\reports;

use App\Models\School;

/** A school's report card choices, with defaults for anything not set. */
class ReportCardSettings
{
  public const DEFAULTS = [
    'head_teacher_name' => '',
    'head_teacher_title' => 'Head teacher',
    'motto' => '',
    'phone' => '',
    'show_positions' => true,      // primary and A-level only; O-level never ranks
    'show_fees_balance' => true,
    'show_photo' => true,
    'show_attendance' => true,
    'show_qr' => true,
    'primary_final' => 'latest',   // latest: the last exam of the term is the final mark; average: the mean of the term's exams
    'footer_note' => 'Not valid without the school stamp.',
  ];

  public static function for(School $school): array
  {
    $saved = is_array($school->report_card_settings) ? $school->report_card_settings : [];

    return array_merge(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
  }

  public static function save(School $school, array $input): array
  {
    $clean = [];
    foreach (self::DEFAULTS as $key => $default) {
      if (is_bool($default)) {
        $clean[$key] = (bool) ($input[$key] ?? false);
      } elseif ($key === 'primary_final') {
        $clean[$key] = in_array($input[$key] ?? '', ['latest', 'average'], true) ? $input[$key] : 'latest';
      } else {
        $clean[$key] = trim(mb_substr((string) ($input[$key] ?? ''), 0, 160));
      }
    }
    // Term mark weights are set on the Exams page; keep them, and the old
    // primary choice they replace until a school saves weights.
    $saved = is_array($school->report_card_settings) ? $school->report_card_settings : [];
    if (isset($saved['exam_weights'])) {
      $clean['exam_weights'] = $saved['exam_weights'];
    }
    $clean['primary_final'] = $saved['primary_final'] ?? 'latest';
    $school->forceFill(['report_card_settings' => $clean])->save();

    return $clean;
  }
}
