<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Read-Only Mode Enabled
    |--------------------------------------------------------------------------
    |
    | When enabled, all POST, PUT, PATCH, and DELETE requests will be blocked
    | except for authentication-related routes. Users can still view data.
    |
    */
    'enabled' => env('READ_ONLY_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Read-Only Mode Message
    |--------------------------------------------------------------------------
    |
    | The message shown to users when they attempt a blocked operation.
    |
    */
    'message' => env('READ_ONLY_MODE_MESSAGE',
        'This system is in read-only mode. You can view data but cannot make changes.'),

    /*
    |--------------------------------------------------------------------------
    | Allowed Route Names
    |--------------------------------------------------------------------------
    |
    | Routes that should continue to work even in read-only mode.
    | These are primarily authentication-related routes.
    |
    */
    'allowed_route_names' => [
        // Login/Logout
        'auth-login-basic',
        'logout',

        // 2FA
        '2fa.verify',
        '2fa.email.send',
        '2fa.email.verify',
        '2fa.email.resend',
        '2fa.authenticate',
        '2fa.verify-setup',
        'two-factor.enable',
        'two-factor.verify',

        // Password Reset
        'password.email',
        'password.update',

        // Email Verification
        'verification.send',

        // Profile password (security)
        'profile.updatePassword',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Path Patterns
    |--------------------------------------------------------------------------
    |
    | Regex patterns for paths that should be allowed even in read-only mode.
    | Use this for routes that may not have named routes.
    |
    */
    'allowed_path_patterns' => [
        '#^auth/login-basic$#',
        '#^logout$#',
        '#^auth/2fa/#',
        '#^2fa/#',
        '#^two-factor-#',
        '#^reset-password$#',
        '#^email/verification-notification$#',
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging Enabled
    |--------------------------------------------------------------------------
    |
    | Whether to log blocked request attempts. Useful for monitoring
    | user activity during the decommissioning period.
    |
    */
    'logging_enabled' => env('READ_ONLY_MODE_LOGGING', true),
];
