<?php

return [
  /*
   * O-level (lower secondary, competence-based) term report.
   *
   * UNEB's UCE result is 20% school-based assessment and 80% end-of-cycle
   * exam. When a term has a school end-of-term assessment (or an S4 mock),
   * the term report blends the two with these weights; without one, the
   * subject level comes from the continuous assessment alone.
   */
  'o_level' => [
    'ca_weight' => (float) env('O_LEVEL_CA_WEIGHT', 20),
    'exam_weight' => (float) env('O_LEVEL_EXAM_WEIGHT', 80),
  ],
];
