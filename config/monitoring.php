<?php

return [
  /*
  |--------------------------------------------------------------------------
  | Developer Email
  |--------------------------------------------------------------------------
  */
  'developer_email' => env('DEVELOPER_EMAIL', 'schoolplus_monitor@fltug.com'),

  /*
  |--------------------------------------------------------------------------
  | Cache Settings
  |--------------------------------------------------------------------------
  */
  'cache_duration' => env('MONITORING_CACHE_DURATION', 5),

  /*
  |--------------------------------------------------------------------------
  | Alert Thresholds
  |--------------------------------------------------------------------------
  */
  'thresholds' => [
    'error_rate_critical' => 100,
    'slow_query_time' => 5,
    'inactive_school_days' => 7,
    'high_debt_amount' => 1000000,
    'low_collection_rate' => 50,
  ],

  /*
  |--------------------------------------------------------------------------
  | Performance Monitoring
  |--------------------------------------------------------------------------
  */
  'performance' => [
    'track_slow_queries' => true,
    'slow_query_threshold' => 1000,
    'enable_query_logging' => env('ENABLE_QUERY_LOGGING', false),
  ],
];
