<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Fees Audit Configuration
  |--------------------------------------------------------------------------
  |
  | Configure the behavior of automated fees auditing and fixing
  |
  */

  'auto_fix' => [

    /*
    | Maximum number of issues that can be auto-fixed without manual review
    | If audit finds more issues than this, auto-fix will be blocked
    */
    'max_issues_threshold' => env('FEES_AUTO_FIX_MAX_ISSUES', 50),

    /*
    | Issue types that are considered safe to auto-fix
    | These are simple balance corrections with low risk
    */
    'safe_issue_types' => [
      'incorrect_term_fees_balance',
      'incorrect_transition_balance',
      'balance_sequence_breaks',
      'negative_balances',
    ],

    /*
    | Issue types that require manual review before fixing
    | These involve data integrity concerns or complex corrections
    */
    'manual_review_required' => [
      'duplicate_term_fees',
      'orphaned_transitions',
      'orphaned_fees',
      'cross_term_inconsistencies',
      'missing_initial_records',
    ],

    /*
    | Enable/disable auto-fix feature entirely
    */
    'enabled' => env('FEES_AUTO_FIX_ENABLED', true),

    /*
    | Maximum percentage of statements that can have issues before blocking auto-fix
    | Example: 0.05 = 5% of statements can have issues
    */
    'max_issue_percentage' => env('FEES_AUTO_FIX_MAX_PERCENTAGE', 0.05),
  ],

  'audit' => [

    /*
    | How long to keep audit result files (in days)
    */
    'retention_days' => env('FEES_AUDIT_RETENTION_DAYS', 90),

    /*
    | Default export format for audit results
    */
    'default_export_format' => env('FEES_AUDIT_EXPORT_FORMAT', 'json'),

    /*
    | Schedule configuration
    */
    'schedule' => [
      'daily_audit_time' => env('FEES_AUDIT_DAILY_TIME', '02:00'),
      'auto_fix_delay_minutes' => env('FEES_AUTO_FIX_DELAY_MINUTES', 30),
    ],
  ],

  'notifications' => [

    /*
    | Admin users to notify when auto-fix is blocked (user IDs)
    | Set in .env as comma-separated list: FEES_AUDIT_ADMIN_USERS=1,2,3
    */
    'admin_users' => array_filter(
      explode(',', env('FEES_AUDIT_ADMIN_USERS', ''))
    ),

    /*
    | Notify admins when auto-fix is blocked
    */
    'notify_on_blocked_auto_fix' => env('FEES_NOTIFY_ON_BLOCKED_AUTO_FIX', true),

    /*
    | Notify admins on successful auto-fix
    */
    'notify_on_auto_fix_success' => env('FEES_NOTIFY_ON_AUTO_FIX_SUCCESS', false),
  ],

];
