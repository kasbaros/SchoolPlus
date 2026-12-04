<?php

return [
  'thresholds' => [
    'students' => 10, // Minimum students to consider task complete
    'classes' => 2,
    'terms' => 1,
    'fees' => 1,
  ],
  'notification_email' => env('SETUP_ASSISTANT_EMAIL', 'imuganzi@fltug.com'),
];
