<?php

return [
  // Re-onboard a school instead of moving it to a new term once it has missed
  // this many whole terms without using the system.
  'reonboard_min_missed_terms' => (int) env('TERM_REONBOARD_MIN_MISSED_TERMS', 1),

  // Fees copied into the next term are drafts. Reminders to confirm them (the red
  // banner and the daily email) start this many days before that term is billed.
  'review_window_days' => (int) env('FEES_REVIEW_WINDOW_DAYS', 21),

  'level_mappings' => [
    1 => 'Baby',
    2 => 'Middle',
    3 => 'Top',
    4 => 'P1',
    5 => 'P2',
    6 => 'P3',
    7 => 'P4',
    8 => 'P5',
    9 => 'P6',
    10 => 'P7',
    11 => 'S1',
    12 => 'S2',
    13 => 'S3',
    14 => 'S4',
    15 => 'S5',
    16 => 'S6',
    17 => 'First Year',
    18 => 'Second Year',
    19 => 'Third Year',
    20 => 'Fourth Year'
  ],
];
