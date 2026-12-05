<?php

return [
  // Re-onboard a school instead of moving it to a new term once it has missed
  // this many whole terms without using the system.
  'reonboard_min_missed_terms' => (int) env('TERM_REONBOARD_MIN_MISSED_TERMS', 1),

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
