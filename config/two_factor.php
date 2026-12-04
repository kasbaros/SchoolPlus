<?php

return [
  'window' => env('2FA_WINDOW', 1), // Time window for code validation
  'secret_length' => env('2FA_SECRET_LENGTH', 32),
  'rate_limit' => env('2FA_RATE_LIMIT', 5),
  'rate_limit_minutes' => env('2FA_RATE_LIMIT_MINUTES', 10),
  'enable_recovery_codes' => true,  // Whether to enable recovery codes
  'recovery_codes_count' => 8,  // Number of recovery codes to generate
];
