<?php
return [
  'term_update_chain' => [
    'initial_delay' => env('TERM_UPDATE_INITIAL_DELAY', 2),
    'inter_job_delay' => env('TERM_UPDATE_INTER_JOB_DELAY', 5),
    'max_tries' => env('TERM_UPDATE_MAX_TRIES', 3),
    'retry_after' => env('TERM_UPDATE_RETRY_AFTER', 60), // seconds
  ]
];
