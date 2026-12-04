<?php

namespace App\Console\Commands;

use App\Jobs\FixTermFeesBalancesJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AutoFixFeesFromAudit extends Command
{
  protected $signature = 'fees:auto-fix-from-audit
                          {--audit-file= : Specific audit file to process}
                          {--max-issues=100 : Maximum total issues to auto-fix}
                          {--allowed-types=* : Only fix specific issue types}
                          {--notify-user= : User ID to notify about fixes}
                          {--dry-run : Preview what would be fixed without making changes}';

  protected $description = 'Automatically fix fees based on audit results if they meet safety criteria';

  // Configuration loaded from config file
  protected array $safeToAutoFix;
  protected array $requireManualReview;

  public function __construct()
  {
    parent::__construct();

    // Load configuration
    $this->safeToAutoFix = config('fees-audit.auto_fix.safe_issue_types', [
      'incorrect_term_fees_balance',
      'incorrect_transition_balance',
      'balance_sequence_breaks',
      'negative_balances',
    ]);

    $this->requireManualReview = config('fees-audit.auto_fix.manual_review_required', [
      'duplicate_term_fees',
      'orphaned_transitions',
      'orphaned_fees',
      'cross_term_inconsistencies',
      'missing_initial_records',
    ]);
  }

  public function handle()
  {
    // Check if auto-fix is enabled
    if (!config('fees-audit.auto_fix.enabled', true)) {
      $this->warn('Auto-fix is disabled in configuration');
      return Command::SUCCESS;
    }

    $this->info('🔍 Analyzing audit results for auto-fix opportunities...');

    // Get the most recent audit file or specified one
    $auditFile = $this->option('audit-file') ?? $this->getLatestAuditFile();

    if (!$auditFile) {
      $this->error('No audit file found. Run fees:audit first.');
      return Command::FAILURE;
    }

    $this->info("Processing audit file: {$auditFile}");

    // Load and analyze audit results
    $auditData = json_decode(Storage::get($auditFile), true);

    if (!$auditData) {
      $this->error('Failed to parse audit file');
      return Command::FAILURE;
    }

    // Analyze if auto-fix is safe
    $analysis = $this->analyzeAuditResults($auditData);

    if ($analysis['safe_to_fix']) {
      $this->info("✅ Auto-fix is SAFE for this audit");
      $this->displayAnalysis($analysis);

      if ($this->option('dry-run')) {
        $this->warn('🔍 DRY RUN MODE - No changes will be made');
        $this->info('Would dispatch fix jobs for the following:');
        $this->displayFixPlan($analysis);
        return Command::SUCCESS;
      }

      // Confirm before proceeding (skip in scheduled mode)
      if ($this->input->isInteractive()) {
        if (!$this->confirm('Proceed with auto-fix?', true)) {
          $this->warn('Auto-fix cancelled by user');
          return Command::SUCCESS;
        }
      }

      // Dispatch fix jobs
      $this->dispatchFixJobs($analysis, $auditData);

      $this->info('✅ Auto-fix jobs dispatched successfully');
      return Command::SUCCESS;

    } else {
      $this->warn('⚠️  Auto-fix is NOT SAFE for this audit');
      $this->displayAnalysis($analysis);
      $this->info('Manual review required. Run: php artisan fees:fix-term-balances --dry-run');

      // Log for monitoring
      Log::warning('Auto-fix skipped - manual review required', [
        'reasons' => $analysis['reasons'],
        'audit_file' => $auditFile,
      ]);

      return Command::SUCCESS;
    }
  }

  protected function getLatestAuditFile(): ?string
  {
    $files = collect(Storage::files('audit_results'))
      ->filter(fn($file) => str_contains($file, 'fees_audit_'))
      ->sortByDesc(fn($file) => Storage::lastModified($file))
      ->first();

    return $files;
  }

  protected function analyzeAuditResults(array $auditData): array
  {
    $summary = $auditData['summary'] ?? [];
    $metadata = $auditData['metadata'] ?? [];
    $totalIssues = $metadata['total_issues'] ?? array_sum($summary);

    $reasons = [];
    $safeToFix = true;

    // Check 1: Total issues threshold
    $maxIssues = (int) $this->option('max-issues');
    if ($totalIssues > $maxIssues) {
      $safeToFix = false;
      $reasons[] = "Too many issues ({$totalIssues} > {$maxIssues} threshold)";
    }

    // Check 2: Issue types - only safe types
    $unsafeIssues = [];
    foreach ($summary as $issueType => $count) {
      if ($count > 0 && in_array($issueType, $this->requireManualReview)) {
        $unsafeIssues[] = "{$issueType} ({$count})";
      }
    }

    if (!empty($unsafeIssues)) {
      $safeToFix = false;
      $reasons[] = "Contains issue types requiring manual review: " . implode(', ', $unsafeIssues);
    }

    // Check 3: Only allow specific types if specified
    $allowedTypes = $this->option('allowed-types');
    if (!empty($allowedTypes)) {
      foreach ($summary as $issueType => $count) {
        if ($count > 0 && !in_array($issueType, $allowedTypes)) {
          $safeToFix = false;
          $reasons[] = "Issue type {$issueType} not in allowed list";
          break;
        }
      }
    }

    // Identify what can be fixed
    $fixableIssues = [];
    $fixableCount = 0;
    foreach ($summary as $issueType => $count) {
      if ($count > 0 && in_array($issueType, $this->safeToAutoFix)) {
        $fixableIssues[$issueType] = $count;
        $fixableCount += $count;
      }
    }

    return [
      'safe_to_fix' => $safeToFix,
      'reasons' => $reasons,
      'total_issues' => $totalIssues,
      'fixable_issues' => $fixableIssues,
      'fixable_count' => $fixableCount,
      'summary' => $summary,
      'metadata' => $metadata,
    ];
  }

  protected function displayAnalysis(array $analysis): void
  {
    $this->newLine();
    $this->info('📊 ANALYSIS RESULTS:');
    $this->table(
      ['Metric', 'Value'],
      [
        ['Total Issues', $analysis['total_issues']],
        ['Fixable Issues', $analysis['fixable_count']],
        ['Safe to Auto-Fix', $analysis['safe_to_fix'] ? '✅ YES' : '❌ NO'],
      ]
    );

    if (!empty($analysis['fixable_issues'])) {
      $this->info('Fixable Issue Types:');
      foreach ($analysis['fixable_issues'] as $type => $count) {
        $this->line("  • {$type}: {$count}");
      }
    }

    if (!empty($analysis['reasons'])) {
      $this->newLine();
      $this->warn('Reasons why auto-fix is blocked:');
      foreach ($analysis['reasons'] as $reason) {
        $this->line("  • {$reason}");
      }
    }

    $this->newLine();
  }

  protected function displayFixPlan(array $analysis): void
  {
    $metadata = $analysis['metadata'];

    $scope = [];
    if (isset($metadata['school_id']) && $metadata['school_id']) {
      $scope[] = "School ID: {$metadata['school_id']}";
    }
    if (isset($metadata['student_id']) && $metadata['student_id']) {
      $scope[] = "Student ID: {$metadata['student_id']}";
    }
    if (isset($metadata['term_id']) && $metadata['term_id']) {
      $scope[] = "Term ID: {$metadata['term_id']}";
    }

    $this->table(
      ['Parameter', 'Value'],
      [
        ['Scope', empty($scope) ? 'All schools' : implode(', ', $scope)],
        ['Current Term Only', $metadata['current_term_only'] ? 'Yes' : 'No'],
        ['Issues to Fix', $analysis['fixable_count']],
      ]
    );
  }

  protected function dispatchFixJobs(array $analysis, array $auditData): void
  {
    $metadata = $analysis['metadata'];
    $notifyUserId = $this->option('notify-user');

    $schoolId = $metadata['school_id'] ?? null;
    $studentId = $metadata['student_id'] ?? null;
    $termId = $metadata['term_id'] ?? null;
    $currentTermOnly = $metadata['current_term_only'] ?? true;

    // If audit was for all schools, dispatch per-school jobs
    if (!$schoolId && !$studentId) {
      $this->dispatchPerSchoolJobs($auditData, $currentTermOnly, $notifyUserId);
    } else {
      // Single job for specific scope
      FixTermFeesBalancesJob::dispatch(
        schoolId: $schoolId,
        studentId: $studentId,
        termId: $termId,
        currentTermOnly: $currentTermOnly,
        isDryRun: false,
        notifyUserId: $notifyUserId ? (int) $notifyUserId : null
      );

      Log::info('Auto-fix job dispatched', [
        'school_id' => $schoolId,
        'student_id' => $studentId,
        'term_id' => $termId,
        'fixable_count' => $analysis['fixable_count'],
      ]);
    }
  }

  protected function dispatchPerSchoolJobs(array $auditData, bool $currentTermOnly, ?string $notifyUserId): void
  {
    // Group issues by school_id from the issues array
    $schoolIssues = [];

    foreach ($auditData['issues'] ?? [] as $issue) {
      // Get school_id from student statement if available
      if (isset($issue['student_id'])) {
        $statement = \App\Models\StudentStatement::where('id', $issue['statement_id'] ?? 0)->first();
        if ($statement) {
          $schoolId = $statement->school_id;
          if (!isset($schoolIssues[$schoolId])) {
            $schoolIssues[$schoolId] = 0;
          }
          $schoolIssues[$schoolId]++;
        }
      }
    }

    // Dispatch job for each school with issues
    foreach ($schoolIssues as $schoolId => $issueCount) {
      FixTermFeesBalancesJob::dispatch(
        schoolId: $schoolId,
        studentId: null,
        termId: null,
        currentTermOnly: $currentTermOnly,
        isDryRun: false,
        notifyUserId: $notifyUserId ? (int) $notifyUserId : null
      );

      $this->info("Dispatched fix job for School ID {$schoolId} ({$issueCount} issues)");

      Log::info('Auto-fix job dispatched for school', [
        'school_id' => $schoolId,
        'issue_count' => $issueCount,
      ]);
    }
  }
}
