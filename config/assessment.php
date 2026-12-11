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

    /*
     * "Set up this term" on the Exams page creates this many activities of
     * integration (A1, A2, A3 …) and one end-of-term exam out of
     * term_exam_max. UNEB doesn't fix the number of activities; schools can
     * add more (A4, A5 …) but only one end-of-term exam per term.
     */
    'activities_per_term' => (int) env('O_LEVEL_ACTIVITIES_PER_TERM', 3),
    'term_exam_max' => (float) env('O_LEVEL_TERM_EXAM_MAX', 100),

    /*
     * Topic-by-topic scores (continuous assessment). Teachers score each
     * learner 1, 2 or 3 per topic. A subject's topic average sits in a band
     * (from 'min' up); on the term report it counts as average / 3 × 100%,
     * alongside activities of integration and project work.
     */
    'topic_scores' => [
      1 => 'Basic',
      2 => 'Moderate',
      3 => 'Outstanding',
    ],
    'topic_bands' => [
      ['min' => 2.5, 'label' => 'Outstanding'],
      ['min' => 1.5, 'label' => 'Moderate'],
      ['min' => 0, 'label' => 'Basic'],
    ],

    /*
     * UCE (end of S4). Candidates sit 7 compulsory subjects plus one or two
     * electives (8 or 9 in all), matched here by subject code. UNEB's
     * results: Result 1 = at least a D in one subject with everything
     * submitted; Result 2 = a compulsory subject missing, fewer than 8
     * subjects, or no CA/project scores (not graded); Result 3 = E in every
     * subject.
     */
    'uce' => [
      'compulsory' => ['ENG', 'MAT', 'HIS', 'GEO', 'PHY', 'CHE', 'BIO'],
      'min_subjects' => 8,
      'max_subjects' => 9,
      'pass_level' => 'D', // a subject at this level or better counts for Result 1
    ],

    /*
     * The UCE project: one integrated project per learner across S3 and S4,
     * on UNEB's theme for the cohort. Each phase is scored on NCDC's four
     * rubric levels; achievement = total / (phases × 4). UNEB's own project
     * checklist scale isn't published, so adjust these when it is.
     */
    'project' => [
      'phases' => [
        'planning' => 'Identification, planning and design',
        'implementation' => 'Implementation',
        'report' => 'Report and presentation',
      ],
      'levels' => [
        4 => 'Thorough',
        3 => 'Satisfactory',
        2 => 'Limited',
        1 => 'Minimal',
      ],
      'stages' => [
        'not_started' => 'Not started',
        'planning' => 'Planning',
        'implementation' => 'Under way',
        'report' => 'Writing up',
        'assessed' => 'Assessed',
      ],
    ],
  ],
];
