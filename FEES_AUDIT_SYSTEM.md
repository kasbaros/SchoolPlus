# Fees Audit & Auto-Fix System

## Overview

This system provides automated detection and intelligent fixing of student fee statement inconsistencies. It uses a two-stage approach:

1. **Audit Stage**: Detects 10 types of issues in fee statements
2. **Auto-Fix Stage**: Intelligently reviews audit results and automatically fixes safe issues

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    DAILY SCHEDULE                            │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  02:00 AM - Run Audit                                        │
│  ├─ fees:audit --current-term-only --export=json            │
│  ├─ Detects 10 types of issues                              │
│  └─ Saves results to storage/app/audit_results/             │
│                                                               │
│  02:30 AM - Auto-Fix (30 min later)                         │
│  ├─ fees:auto-fix-from-audit --max-issues=50                │
│  ├─ Analyzes latest audit results                           │
│  ├─ Checks safety criteria                                  │
│  ├─ If SAFE → Dispatch FixTermFeesBalancesJob               │
│  └─ If UNSAFE → Log & notify admins for manual review       │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```

## Issue Types

### ✅ Auto-Fixable (Safe)
These issues are simple balance corrections with low risk:

- `incorrect_term_fees_balance` - TERM_FEES balance doesn't match amount
- `incorrect_transition_balance` - TERM_TRANSITION balance calculation wrong
- `balance_sequence_breaks` - Balance chain broken in statement sequence
- `negative_balances` - TERM_FEES with negative balance (should never happen)

### ⚠️ Requires Manual Review
These issues involve data integrity concerns:

- `duplicate_term_fees` - Multiple TERM_FEES for same term
- `orphaned_transitions` - TERM_TRANSITION without TERM_FEES
- `orphaned_fees` - TERM_FEES without TERM_TRANSITION
- `cross_term_inconsistencies` - Opening/closing balance mismatch between terms
- `missing_initial_records` - First statement is not TERM_FEES or TERM_INITIAL

## Safety Criteria

Auto-fix will only proceed if ALL of the following are true:

1. ✅ Total issues ≤ max threshold (default: 50)
2. ✅ No "manual review required" issue types present
3. ✅ Only contains "safe to auto-fix" issue types
4. ✅ Auto-fix enabled in configuration

If any criterion fails, the system:
- ❌ Blocks auto-fix
- 📝 Logs detailed reasons
- 📧 Optionally notifies admins
- 📄 Saves audit results for manual review

## Commands

### 1. Audit Command
```bash
# Run audit for current term only
php artisan fees:audit --current-term-only --export=json

# Run audit for all terms
php artisan fees:audit --export=json

# Run audit for specific school
php artisan fees:audit --school_id=1 --current-term-only --export=json

# Run audit with auto-fix immediately (use with caution)
php artisan fees:audit --fix --current-term-only
```

### 2. Auto-Fix Command
```bash
# Review latest audit and auto-fix if safe
php artisan fees:auto-fix-from-audit

# Dry run (preview only)
php artisan fees:auto-fix-from-audit --dry-run

# Specify audit file
php artisan fees:auto-fix-from-audit --audit-file=audit_results/fees_audit_2025-10-28.json

# Set custom threshold
php artisan fees:auto-fix-from-audit --max-issues=100

# Only fix specific issue types
php artisan fees:auto-fix-from-audit --allowed-types=incorrect_term_fees_balance,balance_sequence_breaks

# Notify user when done
php artisan fees:auto-fix-from-audit --notify-user=1
```

### 3. Manual Fix Command
```bash
# Preview what would be fixed
php artisan fees:fix-term-balances --dry-run

# Fix current term for all schools
php artisan fees:fix-term-balances

# Fix specific school
php artisan fees:fix-term-balances --school_id=1

# Fix specific student
php artisan fees:fix-term-balances --student_id=123

# Fix all terms (not just current)
php artisan fees:fix-term-balances --all-terms
```

## Configuration

### File: `config/fees-audit.php`

```php
return [
  'auto_fix' => [
    // Max issues before blocking auto-fix
    'max_issues_threshold' => 50,

    // Enable/disable auto-fix
    'enabled' => true,

    // Issue types configuration
    'safe_issue_types' => [...],
    'manual_review_required' => [...],
  ],

  'notifications' => [
    // Admin user IDs to notify
    'admin_users' => [1],

    // When to send notifications
    'notify_on_blocked_auto_fix' => true,
    'notify_on_auto_fix_success' => false,
  ],
];
```

### Environment Variables

Add to your `.env` file:

```env
# Auto-fix configuration
FEES_AUTO_FIX_ENABLED=true
FEES_AUTO_FIX_MAX_ISSUES=50
FEES_AUTO_FIX_MAX_PERCENTAGE=0.05

# Audit configuration
FEES_AUDIT_RETENTION_DAYS=90
FEES_AUDIT_DAILY_TIME=02:00
FEES_AUTO_FIX_DELAY_MINUTES=30

# Notifications
FEES_AUDIT_ADMIN_USERS=1,2,3
FEES_NOTIFY_ON_BLOCKED_AUTO_FIX=true
FEES_NOTIFY_ON_AUTO_FIX_SUCCESS=false
```

## Jobs (Background Processing)

### 1. AuditStudentFeesJob
```php
use App\Jobs\AuditStudentFeesJob;

// Dispatch audit job
AuditStudentFeesJob::dispatch(
    schoolId: 1,
    studentId: null,
    termId: null,
    currentTermOnly: true,
    autoFix: false,
    notifyUserId: auth()->id()
);
```

### 2. FixTermFeesBalancesJob
```php
use App\Jobs\FixTermFeesBalancesJob;

// Dispatch fix job
FixTermFeesBalancesJob::dispatch(
    schoolId: 1,
    studentId: null,
    termId: null,
    currentTermOnly: true,
    isDryRun: false,
    notifyUserId: auth()->id()
);
```

## Notifications

Both jobs send database notifications when completed:

### FeesAuditCompleted
```json
{
  "title": "Fees Audit Completed",
  "message": "Found 15 issue(s) during the audit for school ID 1.",
  "status": "warning",
  "type": "warning",
  "total_issues": 15,
  "summary": [
    {"type": "incorrect_term_fees_balance", "count": 10},
    {"type": "balance_sequence_breaks", "count": 5}
  ],
  "report_path": "audit_results/fees_audit_2025-10-28_020000.json"
}
```

### TermFeesFixCompleted
```json
{
  "title": "Term Fees Balance Fix Completed",
  "message": "Fixed 10 record(s), 5 already correct. Total processed: 15.",
  "status": "success",
  "type": "success",
  "stats": {
    "total_processed": 15,
    "fixed": 10,
    "skipped": 5,
    "errors": 0
  }
}
```

## Logs

All operations are logged to dedicated files:

- `storage/logs/fees-audit-daily.log` - Daily audit runs
- `storage/logs/fees-auto-fix-daily.log` - Auto-fix decisions and results
- `storage/logs/laravel.log` - Detailed job execution logs

## Manual Review Workflow

When auto-fix is blocked:

1. **Check the audit report**:
   ```bash
   cat storage/app/audit_results/fees_audit_2025-10-28_020000.json
   ```

2. **Review the logs**:
   ```bash
   tail -100 storage/logs/fees-auto-fix-daily.log
   ```

3. **Preview fixes with dry run**:
   ```bash
   php artisan fees:fix-term-balances --dry-run
   ```

4. **Apply fixes if satisfied**:
   ```bash
   php artisan fees:fix-term-balances
   ```

## Testing

Run the test suite:
```bash
php artisan test --filter=FeesAuditTest
```

All 20 tests should pass:
- ✅ 10 audit detection tests
- ✅ 8 fix operation tests
- ✅ 2 job dispatch tests

## Security Considerations

1. **Financial Data**: All fixes are logged with before/after values
2. **Audit Trail**: Uses `LogsFeesAudit` trait for comprehensive logging
3. **Notifications**: Admins are notified when manual review is needed
4. **Dry Run**: Always available to preview changes before applying
5. **Rollback**: Database transactions ensure atomicity

## Monitoring

Monitor the system health by checking:

1. **Audit Success Rate**: How often auto-fix is triggered vs blocked
2. **Issue Trends**: Are certain issue types increasing?
3. **Fix Success Rate**: How many fixes succeed vs fail
4. **Notification Response**: Are admins reviewing manual cases?

Query notifications:
```php
use App\Models\User;

$admin = User::find(1);
$notifications = $admin->notifications()
    ->where('type', 'App\Notifications\FeesAuditCompleted')
    ->latest()
    ->take(10)
    ->get();
```

## Troubleshooting

### Auto-fix not running
1. Check if enabled: `config('fees-audit.auto_fix.enabled')`
2. Check scheduler is running: `php artisan schedule:list`
3. Check logs: `tail -f storage/logs/fees-auto-fix-daily.log`

### Issues not being fixed
1. Check safety criteria in logs
2. Verify issue types are in safe list
3. Check max issues threshold
4. Try manual fix with dry-run first

### Jobs failing
1. Check queue is running: `php artisan queue:work`
2. Check failed jobs: `php artisan queue:failed`
3. Retry failed: `php artisan queue:retry all`

## Future Enhancements

- [ ] Email notifications for admins
- [ ] Web UI for reviewing audit results
- [ ] Per-school auto-fix thresholds
- [ ] Machine learning for anomaly detection
- [ ] Real-time audit triggers on statement changes
