<?php

namespace App\Console\Commands;

use App\Events\FutureTermSetAsCurrent;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Notifications\SchoolTermIssueNotification;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use App\Services\fees\FeeStructureCarryForwardService;
use App\Services\term\NextYearTermsService;
use App\Services\term\ReonboardingService;
use App\Services\term\TermManagementService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use PDOException;
use RuntimeException;
use Symfony\Component\Console\Command\Command as CommandAlias;
use Throwable;


class ManageTerms extends Command
{
  private const MAX_RETRIES = 3;
  private const RETRY_WAIT = 5;
  private const NOTIFICATION_DEDUPE_DAYS = 7;

  protected TermManagementService $termManagementService;

  protected FeesCalculationService $feesCalculationService;

  protected $signature = 'school:manage-terms
        {--school-id= : Specific school ID or "all" for all schools}
        {--dry-run : Simulate without committing changes}
        {--chunk=100 : Number of students to process per batch}
        {--detailed : Show verbose output}
        {--force : Skip lock checking and force execution}
        {--grace-period= : Override the grace period days}
        {--allow-future : Allow setting future terms as current}';
  protected $description = 'Manages school terms by syncing to current term and transitioning to next term';

  public function __construct(TermManagementService $termManagementService)
  {
    parent::__construct();
    $this->termManagementService = $termManagementService;

    // Resolve fees calculation service (singleton via provider)
    $this->feesCalculationService = app(FeesCalculationService::class);

  }

  public function handle(): int
  {
    $executionId = uniqid('term_cmd_', true);
    $startTime = microtime(true);

    try {
      $schools = $this->getSchools();
      if ($schools->isEmpty()) {
        $this->warn('No schools found matching criteria. Exiting.');
        Log::warning('No schools found matching criteria', ['execution_id' => $executionId]);
        return CommandAlias::SUCCESS;
      }

      $processed = 0;
      $skipped = 0;
      $failed = 0;

      foreach ($schools as $school) {
        if (!$this->option('force') && !$this->acquireLock($school->id)) {

          $this->warn("Skipping school {$school->name}: already being processed.");
          $skipped++;
          continue;
        }

        try {
          $this->withRetries(function () use ($school, $executionId) {
            $this->processSchool($school, $executionId);
          });
          $processed++;
        } catch (Exception $e) {
          $this->handleError($school, $e);
          $failed++;
        } finally {
          if (!$this->option('force')) {
            $this->releaseLock($school->id);
          }
        }
      }

      $executionTime = number_format(microtime(true) - $startTime, 2);
      $memoryUsage = number_format(memory_get_usage(true) / 1024 / 1024, 2);


      $this->info("Processed {$processed} schools, skipped {$skipped}, failed {$failed} in {$executionTime} seconds.");
      return CommandAlias::SUCCESS;

    } catch (Exception $e) {
      Log::critical('Critical error in term management command', [
        'execution_id' => $executionId,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);
      $this->error("Command failed with critical error: {$e->getMessage()}");
      return CommandAlias::FAILURE;
    }
  }

  private function getSchools(): Collection
  {
    $schoolId = $this->option('school-id');
    $query = School::where('is_active', 1);

    if ($schoolId === 'all') {
      return $query->get();
    }

    if ($schoolId) {
      if (is_numeric($schoolId)) {
        return $query->where('id', (int)$schoolId)->get();
      } else {
        $this->warn("Invalid school ID: {$schoolId}");
        return new Collection();
      }
    }

    return $query->get();
  }

  private function acquireLock(int $schoolId): bool
  {
    $lockKey = "school:term:lock:{$schoolId}";
    return Cache::add($lockKey, true, 60);
  }

  private function withRetries(callable $callback)
  {
    $attempt = 0;
    $lastException = null;

    while ($attempt < self::MAX_RETRIES) {
      try {
        return $callback();
      } catch (Exception $e) {
        if ($this->isTransientError($e)) {
          $attempt++;
          $lastException = $e;
          $waitTime = self::RETRY_WAIT * (2 ** ($attempt - 1));

          Log::warning("Transient error occurred. Retrying in {$waitTime}s", [
            'attempt' => $attempt,
            'max_retries' => self::MAX_RETRIES,
            'error' => $e->getMessage(),
          ]);

          if ($attempt < self::MAX_RETRIES) {
            sleep($waitTime);
            continue;
          }
        }
        throw $e;
      }
    }

    throw $lastException ?? new RuntimeException('Operation failed after multiple retries');
  }

  private function isTransientError(Exception $e): bool
  {
    $message = strtolower($e->getMessage());
    $transientPatterns = [
      'connection refused',
      'connection timed out',
      'server has gone away',
      'deadlock',
      'lock wait timeout',
      'too many connections',
      'server closed the connection unexpectedly',
      'cannot connect to database server',
    ];

    foreach ($transientPatterns as $pattern) {
      if (strpos($message, $pattern) !== false) {
        return true;
      }
    }

    return false;
  }

  private function processSchool(School $school, string $executionId): void
  {
    $processingSuccessful = DB::transaction(function () use ($school, $executionId) {
      $changesApplied = false;
      $gracePeriodDays = $this->option('grace-period') ?? env('TERM_TRANSITION_GRACE_PERIOD_DAYS', 5);
      $allowFuture = $this->option('allow-future') ?? env('ALLOW_FUTURE_TERM_AS_CURRENT', false);

      $this->infoIfDetailed("Processing school: {$school->name} [ID: {$school->id}] with grace period: {$gracePeriodDays} days, allow_future: {$allowFuture}");

      // A school that missed whole terms must be re-onboarded from a current
      // class list and balances; moving it on would bill students in old classes.
      $reonboarding = app(ReonboardingService::class)->check($school);
      if ($reonboarding) {
        $message = app(ReonboardingService::class)->message($reonboarding);
        $this->warn("Re-onboarding required for {$school->name}: {$message}");
        Log::warning('Term change blocked: school needs re-onboarding', [
          'school_id' => $school->id,
          'missed' => $reonboarding['missed'],
          'execution_id' => $executionId,
        ]);
        $this->notifyAdmin($school, 'Re-onboarding Required', $message);
        return false;
      }

      $currentTermByDate = $this->termManagementService->getCurrentTerm($school->id);
      $activeTerm = Term::where('school_id', $school->id)
        ->where('is_current', 1)
        ->first();

      $totalTerms = Term::where('school_id', $school->id)->count();
      $isNewSchool = $totalTerms === 1;

      if (!$currentTermByDate && !$activeTerm) {
        $futureTerm = $this->termManagementService->getEarliestFutureTerm($school->id);
        if (!$futureTerm) {

          $this->warn("School {$school->name} has no terms defined. Skipping.");
          $this->notifyAdmin(
            $school,
            'No Terms Defined',
            "No terms are defined for {$school->name}. Please create a term to proceed with term management."
          );
          return false;
        }

        if (!$isNewSchool && !$allowFuture) {

          $this->warn("School {$school->name} has no terms defined and future term setting is disabled. Skipping.");
          return false;
        }

        if (!$this->termManagementService->canSetTermAsCurrent($school, $futureTerm, true)) {
          Log::error('Future term is invalid for setting as current', [
            'school_id' => $school->id,
            'school_name' => $school->name,
            'term_id' => $futureTerm->id,
            'term_name' => "{$futureTerm->type} {$futureTerm->academic_year}",
            'start_date' => $futureTerm->start_date,
            'execution_id' => $executionId,
          ]);
          $this->warn("School {$school->name} has an invalid future term ({$futureTerm->type} {$futureTerm->academic_year}). Skipping.");
          $this->notifyAdmin(
            $school,
            'Invalid Future Term',
            "The future term {$futureTerm->type} ({$futureTerm->academic_year}) starting on {$futureTerm->start_date} is invalid (e.g., multiple terms exist or start date too far). Please review and correct."
          );
          return false;
        }

        $this->infoIfDetailed("No previous terms found. Setting future term {$futureTerm->type} {$futureTerm->academic_year} (starting {$futureTerm->start_date}) as current for {$school->name}.");

        if (!$this->option('dry-run')) {
          $this->syncTermStatus($school, $futureTerm);
          $this->ensureFeeStructures($school, $futureTerm);
          $this->syncStudents($school, $futureTerm);
          event(new FutureTermSetAsCurrent($school, $futureTerm));
        } else {
          $this->infoIfDetailed("[Dry Run] Would set future term {$futureTerm->type} {$futureTerm->academic_year} as current for {$school->name}.");
        }

        $changesApplied = true;
        return $changesApplied;
      }

      if ($currentTermByDate && (!$activeTerm || $currentTermByDate->id !== $activeTerm->id || !$currentTermByDate->is_current)) {
        $this->infoIfDetailed("Syncing {$school->name} to current term {$currentTermByDate->type} {$currentTermByDate->academic_year}.");
        if (!$this->option('dry-run')) {
          $this->syncTermStatus($school, $currentTermByDate);
          $this->syncStudents($school, $currentTermByDate);

          // The term became current by date rather than by a transition, so
          // nothing copied its fee structures or billed students for it.
          if ($this->ensureFeeStructures($school, $currentTermByDate)) {
            $billing = $this->feesCalculationService->applyNextTermFeesForManualOverride($school, $currentTermByDate);
            $this->reportUnconfirmedFees($school, $currentTermByDate);
            if ($billing['skipped_no_previous_term']) {
              $this->infoIfDetailed("No earlier term for {$school->name}; students were not billed for {$currentTermByDate->type} {$currentTermByDate->academic_year}.");
            } else {
              $this->infoIfDetailed("Billed {$billing['processed']} students for {$currentTermByDate->type} {$currentTermByDate->academic_year}.");
            }
            if ($billing['errors'] > 0) {
              $this->warn("{$billing['errors']} students failed while applying fees for {$currentTermByDate->type} {$currentTermByDate->academic_year}. Check logs.");
            }
          }
        } else {
          $this->infoIfDetailed("[Dry Run] Would sync {$school->name} to term {$currentTermByDate->type} {$currentTermByDate->academic_year}.");
        }
        $changesApplied = true;

        // From here on the date-based term is the active one; the copy
        // fetched above is stale and would trigger a second transition.
        $activeTerm = $currentTermByDate->fresh();

      }

      if ($activeTerm) {
        // Once the last term of the year is under way, make sure next year's
        // terms exist (as provisional copies) so the year can roll over.
        $this->ensureNextYearTerms($school, $activeTerm);
        $this->ensureUpcomingTermFees($school, $activeTerm);

        $isTermEnded = now()->startOfDay()->isAfter($activeTerm->end_date->startOfDay());
        $daysSinceTermEnded = abs(now()->startOfDay()->diffInDays($activeTerm->end_date->startOfDay()));

        $this->infoIfDetailed("Term end date for {$school->name}: {$activeTerm->end_date}");

        if ($isTermEnded && $daysSinceTermEnded >= $gracePeriodDays) {
          $nextTerm = $this->findNextTerm($school->id, $activeTerm);
          if ($nextTerm && $this->validateTermTransition($school, $activeTerm, $nextTerm)) {
            $feesStructuresReady = $this->updateFeeStructures($school, $activeTerm, $nextTerm);
            if ($feesStructuresReady) {
              $this->infoIfDetailed("Transitioning {$school->name} to next term {$nextTerm->type} {$nextTerm->academic_year}.");
              if (!$this->option('dry-run')) {
                $this->transitionToNextTerm($school, $activeTerm, $nextTerm);
              } else {
                $this->infoIfDetailed("[Dry Run] Would transition {$school->name} to term {$nextTerm->type} {$nextTerm->academic_year}.");
              }
              $changesApplied = true;

            } else {
              Log::error('Term transition aborted due to fee structure duplication failure', [
                'school_id' => $school->id,
                'school_name' => $school->name,
                'from_term' => "{$activeTerm->type} {$activeTerm->academic_year}",
                'to_term' => "{$nextTerm->type} {$nextTerm->academic_year}",
                'execution_id' => $executionId,
              ]);
              $this->warn("Term transition aborted for {$school->name}: Fee structures could not be duplicated.");
              $this->notifyAdmin(
                $school,
                'Fee Structure Duplication Failed',
                "Failed to duplicate fee structures for term {$nextTerm->type} ({$nextTerm->academic_year}). Term transition can't happen until we have the fee structures in place. Please review and correct."
              );
              return false;
            }
          } else {

            $this->warn("No valid next term found for {$school->name}. Please set up the necessary term so that the system can automatically transition to that term. System is now skipping terms transition.");
            return false;
          }
        } else {
          $this->infoIfDetailed($isTermEnded
            ? "Term for {$school->name} has ended but within grace period ({$daysSinceTermEnded}/{$gracePeriodDays} days)."
            : ($activeTerm->start_date && now()->startOfDay()->lt($activeTerm->start_date->startOfDay())
              ? "{$activeTerm->type} {$activeTerm->academic_year} starts on {$activeTerm->start_date->format('j M Y')}, so there is no term to close yet."
              : "{$activeTerm->type} {$activeTerm->academic_year} runs until {$activeTerm->end_date->format('j M Y')}, so there is no term to close yet."));
        }
      }

      return $changesApplied;
    }, 5);

    $this->remindAboutUnconfirmedYear($school);

    if ($processingSuccessful && $this->option('dry-run')) {
      DB::rollBack();
      $this->infoIfDetailed("[Dry Run] Changes would be applied for {$school->name} but rolled back for simulation.");
      Log::info('[Dry Run] Changes simulated but rolled back', [
        'school_id' => $school->id,
        'school_name' => $school->name,
        'execution_id' => $executionId,
      ]);
    } else if (!$processingSuccessful) {
      $this->infoIfDetailed("No changes applied for {$school->name}.");
    }
  }

  /**
   * Copy fees into the next term of the same year one term early, flagged for
   * review, as a draft the school can change freely until it confirms it.
   */
  private function ensureUpcomingTermFees(School $school, Term $activeTerm): void
  {
    $sequence = app(NextYearTermsService::class)->sequenceFor($activeTerm);
    if (!$sequence) {
      return;
    }
    $index = array_search($activeTerm->type, $sequence, true);
    if ($index === false || !isset($sequence[$index + 1])) {
      return; // last term of the year: ensureNextYearTerms handles next year's first term
    }

    $next = Term::withoutGlobalScopes()
      ->where('school_id', $school->id)
      ->where('academic_year', $activeTerm->academic_year)
      ->where('type', $sequence[$index + 1])
      ->first();
    if (!$next || FeesStructure::termIsBilled($next)) {
      return;
    }

    $dryRun = (bool) $this->option('dry-run');
    $result = app(FeeStructureCarryForwardService::class)->ensureForTerm($school, $next, $dryRun);
    if ($result['status'] !== FeeStructureCarryForwardService::STATUS_COPIED) {
      return;
    }

    $termName = "{$next->type} {$next->academic_year}";
    $verb = $dryRun ? '[Dry Run] Would copy' : 'Copied';
    $this->infoIfDetailed("{$verb} {$result['count']} fee structures into {$termName} early, for review before it is billed.");
    if (!$dryRun) {
      Log::info('ManageTerms: copied fees into upcoming term for review', [
        'school_id' => $school->id,
        'term_id' => $next->id,
        'count' => $result['count'],
      ]);
    }
  }

  /**
   * Create next year's terms (and copy fees into its first term) when the
   * school is in the last term of its year and that term has started.
   */
  private function ensureNextYearTerms(School $school, Term $activeTerm): void
  {
    $service = app(NextYearTermsService::class);
    if (!$service->isLastOfYear($activeTerm) || now()->startOfDay()->lt($activeTerm->start_date->startOfDay())) {
      return;
    }

    $result = $service->ensure($school, $activeTerm, (bool) $this->option('dry-run'));
    if (!$result['target_year']) {
      return;
    }

    $prefix = $this->option('dry-run') ? '[Dry Run] Would create' : 'Created';
    foreach ($result['created'] as $term) {
      $this->infoIfDetailed("{$prefix} provisional {$term->type} {$term->academic_year}: {$term->start_date->format('j M Y')} – {$term->end_date->format('j M Y')}.");
    }
    foreach ($result['skipped'] as $type => $why) {
      $this->warn("Could not set up {$type} {$result['target_year']} for {$school->name}: {$why}.");
    }
    if ($result['fees']) {
      $this->infoIfDetailed("Fees for the first term of {$result['target_year']}: {$result['fees']['status']} ({$result['fees']['count']} structures).");
    }

    if ($result['created'] && !$this->option('dry-run')) {
      $lines = collect($result['created'])
        ->map(fn ($t) => "- {$t->type} {$t->academic_year}: {$t->start_date->format('j M Y')} to {$t->end_date->format('j M Y')}")
        ->implode("\n");
      $this->notifyAdmin(
        $school,
        "Next year's terms were set up with copied dates",
        "{$activeTerm->type} {$activeTerm->academic_year} is the last term of the year, so the system created next year's terms by copying last year's dates:\n\n{$lines}\n\n"
          . "These dates are provisional. Open Terms, correct them and press Confirm dates. "
          . ($result['fees'] && $result['fees']['status'] === 'copied'
            ? "This year's fees were also copied into the first term of {$result['target_year']} as drafts. Change them under Fees structures whenever you are ready, then press Confirm fees; you will be reminded as billing gets close."
            : '')
      );
    }
  }

  /**
   * Draft fees are billed as they stand when nobody confirmed them in time.
   * Say so once, so the school can correct any wrong amount with an adjustment.
   */
  private function reportUnconfirmedFees(School $school, Term $term): void
  {
    if ($this->option('dry-run')) {
      return;
    }
    $drafts = FeesStructure::withoutGlobalScopes()
      ->whereNull('deleted_at')
      ->where('school_id', $school->id)
      ->where('term_id', $term->id)
      ->where('needs_review', true)
      ->whereNull('reviewed_at')
      ->count();
    if (!$drafts) {
      return;
    }

    $termName = "{$term->type} {$term->academic_year}";
    Log::warning('Term billed with unconfirmed draft fees', ['school_id' => $school->id, 'term_id' => $term->id, 'drafts' => $drafts]);
    $this->warn("{$school->name}: {$drafts} fees for {$termName} were billed without being confirmed.");
    $this->notifyAdmin(
      $school,
      "{$termName} was billed at fees nobody confirmed",
      "Students were billed for {$termName} today. {$drafts} of its fees were still drafts copied from the term before, "
        . "so students were charged those amounts as they stood. Check them under Fees structures; if any is wrong, "
        . "correct what students owe with a fee adjustment."
    );
  }

  /** A daily reminder while next year's dates or fees are still unconfirmed. */
  private function remindAboutUnconfirmedYear(School $school): void
  {
    if ($this->option('dry-run')) {
      return;
    }

    $pending = app(NextYearTermsService::class)->pending($school->id);
    if ($pending['terms']->isEmpty() && $pending['fees']->isEmpty()) {
      return;
    }

    $parts = [];
    if ($pending['terms']->isNotEmpty()) {
      $parts[] = 'Term dates still copied from last year and not confirmed:' . "\n"
        . $pending['terms']->map(fn ($t) => "- {$t->type} {$t->academic_year}: {$t->start_date->format('j M Y')} to {$t->end_date->format('j M Y')}")->implode("\n");
    }
    if ($pending['fees']->isNotEmpty()) {
      $parts[] = 'Draft fees copied from the term before and not confirmed yet:' . "\n"
        . $pending['fees']->map(fn ($r) => "- {$r->type} {$r->academic_year}: {$r->structures} fees, billed on {$r->bills_on->format('j M Y')}")->implode("\n");
    }

    // Today's date keeps the 7-day duplicate check from silencing the daily reminder.
    $this->notifyAdmin(
      $school,
      'Reminder (' . now()->format('j M Y') . "): term dates or fees need confirming",
      implode("\n\n", $parts) . "\n\nStudents are billed at the draft amounts on the billing date if nobody confirms them. Open Terms to confirm the dates, and Fees structures to change the amounts and press Confirm fees."
    );
  }

  private function infoIfDetailed(string $message): void
  {
    if ($this->option('detailed')) {
      $this->info($message);
    }
  }

  private function notifyAdmin(School $school, string $subject, string $message): void
  {
    if ($this->option('dry-run')) {
      $this->infoIfDetailed("[Dry Run] Would notify admin about: {$subject}");
      Log::info('[Dry Run] Would notify admin', [
        'school_id' => $school->id,
        'school_name' => $school->name,
        'subject' => $subject,
        'message' => $message,
      ]);
      return;
    }

    $admin = $school->users()->where('role', 'admin')->first();
    if (!$admin) {
      Log::error('No admin found to notify', [
        'school_id' => $school->id,
        'school_name' => $school->name,
        'subject' => $subject,
      ]);
      return;
    }

    $subjectWithSchool = "[{$school->name}] {$subject}";
    $messageWithSchool = "School: {$school->name}\n\n{$message}";

    $notificationData = [
      'subject' => $subjectWithSchool,
      'message' => $messageWithSchool,
      'school_id' => $school->id
    ];


    if ($this->hasRecentNotification($school->id, $admin->id, SchoolTermIssueNotification::class, $notificationData)) {

      $this->infoIfDetailed("Skipping duplicate notification for {$school->name}: {$subject}");
      return;
    }

    try {
      DB::transaction(function () use ($admin, $subjectWithSchool, $messageWithSchool, $school) {
        Notification::send($admin, new SchoolTermIssueNotification($subjectWithSchool, $messageWithSchool, $school->id));
      });
    } catch (Exception $e) {
      Log::error('Failed to send notification', [
        'school_id' => $school->id,
        'school_name' => $school->name,
        'admin_id' => $admin->id,
        'subject' => $subjectWithSchool,
        'error' => $e->getMessage(),
      ]);
    }
  }

  private function hasRecentNotification(int $schoolId, int $notifiableId, string $notificationType, array $data): bool
  {
    $dedupeId = md5($data['subject'] . $data['message'] . $schoolId);
    $cutoffDate = now()->subDays(self::NOTIFICATION_DEDUPE_DAYS);

    $query = DB::table('notifications')
      ->where('notifiable_id', $notifiableId)
      ->where('notifiable_type', 'App\Models\User')
      ->where('type', $notificationType)
      ->where('school_id', $schoolId)
      ->where('created_at', '>=', $cutoffDate)
      ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.dedupe_id')) = ?", [$dedupeId]);

    $exists = $query->exists();

    return $exists;
  }


  private function syncTermStatus(School $school, Term $term): void
  {
    if ($this->option('dry-run')) {
      $this->infoIfDetailed("[Dry Run] Would sync term {$term->type} for school {$school->name}.");
      return;
    }

    // Clear all current flags for this school's terms
    Term::where('school_id', $school->id)
      ->where('is_current', 1)
      ->update(['is_current' => 0]);

    // Set the new term as current
    Term::where('id', $term->id)->update(['is_current' => 1]);

    // Clear term cache
    Cache::forget("current_term_{$school->id}");
  }

  private function syncStudents(School $school, Term $term): void
  {
    $chunkSize = (int)$this->option('chunk');
    $termNumber = $this->extractTermNumber($term->type);
    $processed = 0;
    $errors = 0;

    Student::where('school_id', $school->id)
      ->where('deactivated', 0)
      ->chunk($chunkSize, function ($students) use ($term, $termNumber, &$processed, &$errors) {
        foreach ($students as $student) {
          if ($this->option('dry-run')) {
            $this->infoIfDetailed("[Dry Run] Would sync student {$student->id} to term {$term->id}.");
            continue;
          }

          try {
            $student->update([
              'current_term_id' => $term->id,
              'current_study_term' => $termNumber,
            ]);
            $processed++;
          } catch (Exception $e) {
            $errors++;
            Log::error('Failed to sync student', [
              'student_id' => $student->id,
              'term_id' => $term->id,
              'error' => $e->getMessage(),
            ]);
          }
        }
      });

    $this->infoIfDetailed("Synced {$processed} students to term {$term->type} {$term->academic_year}, {$errors} errors");

    if ($errors > 0) {
      $this->warn("Encountered {$errors} errors while syncing students to term {$term->type}");
    }

  }

  private function extractTermNumber(string $termType): int
  {
    if (preg_match('/(\d+)/', $termType, $matches)) {
      return (int)$matches[1];
    }
    return 1;
  }

  private function findNextTerm(int $schoolId, Term $currentTerm): ?Term
  {
    $termSequence = ['1st Term', '2nd Term', '3rd Term'];
    $currentIndex = array_search($currentTerm->type, $termSequence);

    $school = School::find($schoolId);

    if ($currentIndex === false) {
      $this->notifyAdmin(
        $school,
        'Invalid Term Type',
        "The term type {$currentTerm->type} is not recognized. Term transition aborted."
      );
      return null;
    }

    if ($currentIndex === count($termSequence) - 1) {
      $nextTermType = $termSequence[0];
      $nextAcademicYear = $currentTerm->academic_year ? (int)$currentTerm->academic_year + 1 : now()->year + 1;
    } else {
      $nextTermType = $termSequence[$currentIndex + 1];
      $nextAcademicYear = $currentTerm->academic_year ?: now()->year;
    }

    $nextTerm = Term::where('school_id', $schoolId)
      ->where('type', $nextTermType)
      ->where('academic_year', $nextAcademicYear)
      ->first();

    if ($nextTerm) {
      if (empty($nextTerm->academic_year)) {
        $nextTerm->academic_year = $nextAcademicYear;
        if (!$this->option('dry-run')) {
          $nextTerm->save();
        }
      }
      return $nextTerm;
    }

    $nextTerm = Term::where('school_id', $schoolId)
      ->where('start_date', '>', $currentTerm->end_date)
      ->orderBy('start_date', 'asc')
      ->first();

    if ($nextTerm) {
      if (empty($nextTerm->academic_year)) {
        $nextTerm->academic_year = in_array($nextTerm->type, $termSequence)
          ? ($currentIndex === count($termSequence) - 1 ? now()->year + 1 : now()->year)
          : now()->year;
        if (!$this->option('dry-run')) {
          $nextTerm->save();
        }
      }
      return $nextTerm;
    }

    $this->notifyAdmin(
      $school,
      'No Next Term Found',
      "No valid next term found after {$currentTerm->type} ({$currentTerm->academic_year}). Term transition aborted."
    );
    return null;
  }

  private function validateTermTransition(School $school, Term $currentTerm, Term $nextTerm): bool
  {
    if ($nextTerm->start_date->isBefore($currentTerm->end_date)) {

      $this->notifyAdmin(
        $school,
        'Invalid Term Dates',
        "The next term ({$nextTerm->type} {$nextTerm->academic_year}) starts before the current term ends. Please correct the term dates."
      );

      return false;
    }

    $daysBetweenTerms = $nextTerm->start_date->diffInDays($currentTerm->end_date);
    if ($daysBetweenTerms > 180) {

      $this->notifyAdmin(
        $school,
        'Large Gap Between Terms',
        "There is a {$daysBetweenTerms} day gap between the current term and next term. Please verify this is correct."
      );

      $this->warn("Large gap of {$daysBetweenTerms} days between terms for school {$school->name}");
    }

    return true;
  }

  /**
   * Copy fee structures into the term about to become current. Returns true
   * when it has structures afterwards, false when there was nothing to copy.
   */
  private function ensureFeeStructures(School $school, Term $term): bool
  {
    $carryForward = app(FeeStructureCarryForwardService::class);
    $result = $carryForward->ensureForTerm($school, $term, (bool) $this->option('dry-run'));
    $termName = "{$term->type} {$term->academic_year}";

    if ($result['status'] === FeeStructureCarryForwardService::STATUS_EXISTING) {
      $this->infoIfDetailed("Fee structures already exist for {$termName} ({$result['count']}). Skipping duplication.");
      return true;
    }

    if ($result['status'] === FeeStructureCarryForwardService::STATUS_COPIED) {
      $source = "{$result['source_term']->type} {$result['source_term']->academic_year}";
      $verb = $this->option('dry-run') ? '[Dry Run] Would copy' : 'Copied';
      $this->infoIfDetailed("{$verb} {$result['count']} fee structures for {$school->name} from {$source} to {$termName}.");
      return true;
    }

    $this->warn("No fee structures for {$termName} and no earlier term has any to copy for {$school->name}.");
    $this->notifyAdmin(
      $school,
      'Missing Fee Structures',
      "No fee structures were found for {$termName}, and no earlier term has any to copy. Please add them on the fees structures page so students can be billed."
    );

    return false;
  }

  private function updateFeeStructures(School $school, Term $currentTerm, Term $newTerm): bool
  {
    // Copies from the most recent term that has structures, which is
    // normally $currentTerm, and stamps them with $newTerm's academic year.
    return $this->ensureFeeStructures($school, $newTerm);
  }

  private function transitionToNextTerm(School $school, Term $currentTerm, Term $nextTerm): void
  {
    if ($this->option('dry-run')) {
      $this->infoIfDetailed("[Dry Run] Would transition school {$school->name} from {$currentTerm->type} to {$nextTerm->type}");
      return;
    }

    // Clear all current flags
    Term::where('school_id', $school->id)
      ->where('is_current', 1)
      ->update(['is_current' => 0]);

    // Set next term as current
    Term::where('id', $nextTerm->id)->update(['is_current' => 1]);

    // Clear term cache
    Cache::forget("current_term_{$school->id}");

    // Sync students to new term
    $this->syncStudents($school, $nextTerm);

    // Apply next term fees for every active student (structure + carry-forward + excess)
    $this->applyNextTermFeesForAllStudents($school, $currentTerm, $nextTerm);
    $this->reportUnconfirmedFees($school, $nextTerm);

    $this->infoIfDetailed("Transitioned {$school->name} from {$currentTerm->type} {$currentTerm->academic_year} to {$nextTerm->type} {$nextTerm->academic_year}");

  }

  private function applyNextTermFeesForAllStudents(School $school, Term $currentTerm, Term $nextTerm): void
  {
    $chunkSize = (int)$this->option('chunk');
    $dryRun = (bool)$this->option('dry-run');

    $processed = 0;
    $errors = 0;
    $affectedStudentIds = [];

    Student::where('school_id', $school->id)
      ->where('deactivated', 0)
      ->chunk($chunkSize, function ($students) use ($currentTerm, $nextTerm, $dryRun, &$processed, &$errors, &$affectedStudentIds) {
        foreach ($students as $student) {
          try {
            $this->feesCalculationService->applyNextTermFees($student, $currentTerm, $nextTerm, $dryRun);
            $processed++;
            $affectedStudentIds[] = $student->id;
          } catch (Throwable $e) {
            $errors++;
            Log::error('Failed applying next term fees for student', [
              'student_id' => $student->id,
              'from_term_id' => $currentTerm->id,
              'to_term_id' => $nextTerm->id,
              'error' => $e->getMessage(),
            ]);
          }
        }
      });

    // After processing all students, clear all fees-related caches to ensure the index view updates
    if (!$dryRun && $processed > 0) {
      app(FeesCacheService::class)->handleBatchOperation($school->id, $affectedStudentIds);
      $this->infoIfDetailed("Cleared caches for {$processed} processed students.");
    }

    $this->infoIfDetailed("Applied next term fees for {$processed} students; {$errors} failures.");
    if ($errors > 0) {
      $this->warn("Some students failed while applying next term fees ({$errors}). Check logs.");
    }
  }

  private function handleError(School $school, Exception $e): void
  {
    $errorContext = [
      'school_id' => $school->id,
      'school_name' => $school->name,
      'error' => $e->getMessage(),
      'trace' => $e->getTraceAsString(),
    ];

    Log::error('Error processing school term management', $errorContext);
    $this->error("Error processing school {$school->name}: {$e->getMessage()}");

    $notifyAdmin = false;
    $notificationSubject = '';
    $notificationMessage = '';

    if ($e instanceof PDOException || $e instanceof QueryException) {
      $notifyAdmin = true;
      $notificationSubject = 'Database Error During Term Processing';
      $notificationMessage = "A database error occurred while processing terms for your school: {$e->getMessage()}";
    } elseif ($e instanceof RuntimeException) {
      if (strpos($e->getMessage(), 'fees') !== false ||
        strpos($e->getMessage(), 'term') !== false ||
        strpos($e->getMessage(), 'student') !== false) {
        $notifyAdmin = true;
        $notificationSubject = 'Term Processing Error';
        $notificationMessage = "An error occurred during term processing: {$e->getMessage()}";
      }
    } else {
      $notifyAdmin = true;
      $notificationSubject = 'Unexpected Error During Term Processing';
      $notificationMessage = "An unexpected error occurred while processing terms for your school. Technical details: {$e->getMessage()}";
    }

    if ($notifyAdmin && !$this->option('dry-run')) {
      $this->notifyAdmin($school, $notificationSubject, $notificationMessage);
    }
  }

  private function releaseLock(int $schoolId): void
  {
    $lockKey = "school:term:lock:{$schoolId}";
    Cache::forget($lockKey);
  }

}
