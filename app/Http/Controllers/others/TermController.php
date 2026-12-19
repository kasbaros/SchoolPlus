<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Term;
use App\Rules\EndDateAfterStartDate;
use App\Services\term\ReonboardingService;
use App\Services\term\TermManagementService;
use App\Services\term\TermSetupService;
use App\Services\term\TermSyncService;
use Artisan;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class TermController extends Controller
{
  public function index(): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $school = auth()->user()->school;
    $schoolType = $school->type;

    $terms = Term::where('school_id', $school->id)
      ->orderBy('academic_year', 'desc')
      ->orderBy('start_date', 'desc')
      ->paginate(10);

    // Get last term update run time from cache or log
    $lastTermUpdateRun = Cache::get("last_term_update_run_{$school->id}");
    if ($lastTermUpdateRun) {
      $lastTermUpdateRun = Carbon::parse($lastTermUpdateRun)->format('M d, Y h:i A');
    } else {
      $lastTermUpdateRun = 'Never (or not recorded)';
    }

    // A school away a whole term or more is re-onboarded, not moved on; say so up front.
    $reonboarding = app(ReonboardingService::class);
    $reonboardCheck = $reonboarding->check($school);
    $reonboardSince = $reonboardCheck
      ? $reonboardCheck['last_term']->type . ' ' . $reonboarding->yearOf($reonboardCheck['last_term'])
      : null;

    // "Set up the year's terms": suggestions for this year and next.
    $setupService = app(TermSetupService::class);
    $setupYears = [];
    foreach ($setupService->years() as $y) {
      $setupYears[$y] = $setupService->suggest($school, $y);
    }
    $setupDefault = (int) old('setup_year', $setupService->defaultYear($school));
    $setupNeeded = $setupService->hasRoom($school, $setupDefault)
      && !Term::where('school_id', $school->id)->where('end_date', '>=', Carbon::today())->exists();

    return view('content.terms.index', compact(
      'terms', 'schoolType', 'lastTermUpdateRun', 'reonboardCheck', 'reonboardSince',
      'setupYears', 'setupDefault', 'setupNeeded'
    ));
  }

  /** Save the terms ticked in "Set up the year's terms". */
  public function setup(Request $request, TermSetupService $setup): RedirectResponse
  {
    $school = auth()->user()->school;

    $data = $request->validate([
      'setup_year' => 'required|integer',
      'rows' => 'array',
      'rows.*.include' => 'nullable|boolean',
      'rows.*.start' => 'nullable|date_format:Y-m-d',
      'rows.*.end' => 'nullable|date_format:Y-m-d',
    ]);

    try {
      $created = $setup->create($school, (int) $data['setup_year'], $data['rows'] ?? [], auth()->user());
    } catch (\Illuminate\Validation\ValidationException $e) {
      return redirect()->back()->withInput()->withErrors($e->errors(), 'setup');
    }

    $names = collect($created)->pluck('type')->all();
    $list = count($names) > 1
      ? implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names)
      : $names[0];

    $msg = "Added {$list} {$data['setup_year']}.";
    if (app(ReonboardingService::class)->check($school)) {
      $msg .= ' Next, re-onboard the school so the new term starts from a current class list.';
    }

    return redirect()->route('terms.index')->with('success', $msg);
  }

  public function destroy(Term $term)
  {
    $term->delete();

    return redirect()->back()->with('success', 'Term deleted successfully!');
  }

  /**
   * Every action that can move the school to another term or bill it stops
   * here when the school missed whole terms and must be re-onboarded first.
   */
  private function reonboardingBlock(School $school)
  {
    $service = app(ReonboardingService::class);
    $check = $service->check($school);
    if (!$check) {
      return null;
    }

    return response()->json([
      'success' => false,
      'reonboarding' => true,
      'message' => $service->message($check),
    ], 409);
  }

  public function runUpdateJob(Request $request)
  {
    $school = auth()->user()->school;
    if ($blocked = $this->reonboardingBlock($school)) {
      return $blocked;
    }
    $user = auth()->user();

    // Safety net: Prevent double-click spam or accidental double runs
    $lockKey = "manual_term_update_lock_{$school->id}";
    if (Cache::has($lockKey)) {
      return response()->json([
        'success' => false,
        'message' => 'Term update is already running or was just completed. Please wait a minute before trying again.'
      ], 429);
    }

    // Acquire lock for 10 minutes
    Cache::put($lockKey, true, now()->addMinutes(10));

    // A transition bills every student, which takes minutes for a big school.
    // Without this, PHP's 30-second limit kills the request mid-way: the
    // transaction rolls back, the lock is never released, and the user is
    // locked out for 10 minutes with nothing done.
    @set_time_limit(0);
    ignore_user_abort(true);

    try {
      // The scheduled command only processes active schools. Someone running
      // the update from inside the app is using the system, so mark the
      // school active first (this also re-enables its MSACCO lookups).
      $activated = $this->activateSchool($school);

      // Run the FULL real command — this is what fixes everything
      $exitCode = Artisan::call('school:manage-terms', [
        '--school-id' => $school->id,
        '--detailed' => true,
        '--force' => true,     // Bypass any existing lock
        '--allow-future' => true,
        '--chunk' => 100,
      ]);

      $output = Artisan::output();

      // Record the update time
      Cache::put("last_term_update_run_{$school->id}", now(), now()->addDays(30));

      Log::info('Manual full term update triggered via Quick Settings', [
        'user_id' => $user->id,
        'school_id' => $school->id,
        'exit_code' => $exitCode,
        'output' => trim($output),
      ]);

      $lines = $this->summariseCommandOutput($output);
      if ($activated) {
        array_unshift($lines, 'School marked as active (it had been inactive, so term updates and MSACCO payments were switched off).');
      }

      if ($exitCode !== 0) {
        return response()->json([
          'success' => false,
          'message' => 'Term update finished with errors. ' . implode(' ', $lines ?: ['Check the logs for details.']),
        ], 500);
      }

      $nothingChanged = str_contains($output, 'No changes applied') || str_contains($output, 'No schools found');
      $headline = $nothingChanged && !$activated
        ? 'Term update ran, but nothing needed changing.'
        : 'Full term update completed.';

      return response()->json([
        'success' => true,
        // Plain text: the toast prints it as text, so markup would show literally.
        'message' => $headline . ($lines ? ' ' . implode(' ', $lines) : ''),
        'changed' => !$nothingChanged || $activated,
      ]);

    } catch (Exception $e) {
      Log::error('Manual term update failed', [
        'user_id' => $user->id,
        'school_id' => $school->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Term update failed: ' . $e->getMessage()
      ], 500);
    } finally {
      // Always release lock
      Cache::forget($lockKey);
    }
  }

  /**
   * Mark the school active and drop the API's cached copy of it, so the
   * MSACCO school lookups see the change at once instead of after the
   * cache expires. Returns true when the school was inactive.
   */
  private function activateSchool(School $school): bool
  {
    if ((int) $school->is_active === 1) {
      return false;
    }

    School::withoutGlobalScopes()->where('id', $school->id)->update(['is_active' => 1]);
    $school->is_active = 1;

    foreach (['active', 'all'] as $suffix) {
      Cache::forget("school:id:{$school->id}:{$suffix}");
      if (!empty($school->msacco_number)) {
        Cache::forget('school:msacco:' . md5($school->msacco_number) . ":{$suffix}");
      }
    }

    Log::info('School activated from manual term update', [
      'user_id' => auth()->id(),
      'school_id' => $school->id,
    ]);

    return true;
  }

  /**
   * The lines of the command's output worth showing to the user.
   */
  private function summariseCommandOutput(string $output): array
  {
    $noise = ['Processing school:', 'Term end date for', 'Processed ', 'No changes applied'];

    return collect(preg_split('/\R/', trim($output)))
      ->map(fn ($line) => trim($line))
      ->filter(fn ($line) => $line !== '' && !collect($noise)->contains(fn ($n) => str_starts_with($line, $n)))
      ->values()
      ->all();
  }

  /**
   * Refresh/re-sync current term status - NOW WITH COMPREHENSIVE SYNC
   * This updates term flags, students, and creates missing fees records
   */
  public function refreshTermStatus(Request $request, TermManagementService $termService, TermSyncService $syncService)
  {
    $school = auth()->user()->school;
    if ($blocked = $this->reonboardingBlock($school)) {
      return $blocked;
    }

    try {
      // Get the term that should be current based on today's date
      $termByDate = $termService->getCurrentTerm($school->id);

      // Get the term that is marked as current in the database
      $activeTerm = Term::where('school_id', $school->id)
        ->where('is_current', 1)
        ->first();

      $changes = [];

      // If there's a term that should be current by date and it doesn't match what's marked
      if ($termByDate && (!$activeTerm || $termByDate->id !== $activeTerm->id)) {
        // Clear all current flags
        Term::where('school_id', $school->id)->update(['is_current' => 0]);

        // Set the correct term as current
        Term::where('id', $termByDate->id)->update(['is_current' => 1]);

        // Clear cache
        Cache::forget("current_term_{$school->id}");

        $changes[] = "Synced current term to: {$termByDate->type} {$termByDate->academic_year}";

        Log::info('Term status refreshed via Quick Settings', [
          'user_id' => auth()->id(),
          'school_id' => $school->id,
          'previous_term_id' => $activeTerm?->id,
          'new_term_id' => $termByDate->id,
        ]);
      }

      // NOW: Run comprehensive sync to update students and fees
      $syncResult = $syncService->syncAllToCurrentTerm($school);

      if ($syncResult['success']) {
        $stats = $syncResult['stats'];
        if (!empty($stats['fee_structures_message'])) {
          $changes[] = $stats['fee_structures_status'] === 'no_source'
            ? "⚠ " . $stats['fee_structures_message']
            : $stats['fee_structures_message'];
        }
        if ($stats['students_synced'] > 0) {
          $changes[] = "Synced {$stats['students_synced']} students to current term";
        }
        if ($stats['fees_processed'] > 0) {
          $changes[] = "{$stats['fees_processed']} students have fees for current term";
        }
        if ($stats['fees_skipped_no_previous_term']) {
          $changes[] = "No balances to carry forward: there is no term before the current one.";
        }
        if ($stats['fees_errors'] > 0) {
          $changes[] = "⚠ {$stats['fees_errors']} students' fees could not be processed.";
        }
      } else {
        $changes[] = "Sync warning: {$syncResult['error']}";
      }

      // If no term should be current by date, but one is marked, we need to find the appropriate one
      if (!$termByDate && $activeTerm) {
        // Check if the active term has ended
        if (now()->startOfDay()->isAfter($activeTerm->end_date->startOfDay())) {
          $changes[] = "Current term ({$activeTerm->type} {$activeTerm->academic_year}) has ended. Use 'Run Full Term Update' to transition.";
        } else if (empty($changes) || !str_contains(implode('', $changes), 'Synced')) {
          $changes[] = "Current term is correct: {$activeTerm->type} {$activeTerm->academic_year}";
        }
      }

      // If no term at all is set as current
      if (!$termByDate && !$activeTerm) {
        // Try to find any term that could be current
        $futureTerm = $termService->getEarliestFutureTerm($school->id);
        if ($futureTerm) {
          $changes[] = "No current term set. Next upcoming term: {$futureTerm->type} {$futureTerm->academic_year} (starts {$futureTerm->start_date->format('M d, Y')})";
        } else {
          $changes[] = "No current or future terms found. Please create a term.";
        }
      }

      if (empty($changes)) {
        $changes[] = "Current term status is already correct: {$activeTerm->type} {$activeTerm->academic_year}";
      }

      return response()->json([
        'success' => true,
        'message' => implode(' ', $changes),
      ]);

    } catch (Exception $e) {
      Log::error('Term status refresh failed', [
        'user_id' => auth()->id(),
        'school_id' => $school->id,
        'error' => $e->getMessage(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to refresh term status: ' . $e->getMessage()
      ], 500);
    }
  }

  public function update(Request $request, Term $term): RedirectResponse
  {
    $schoolType = auth()->user()->school->type;

    if ($schoolType === 'tertiary') {
      $validTypes = ['1st Semester', '2nd Semester'];
    } else {
      $validTypes = ['1st Term', '2nd Term', '3rd Term'];
    }

    $validatedData = $request->validate([
      'start_date' => ['required', 'date'],
      'end_date' => [
        'required',
        'date',
        new EndDateAfterStartDate($request->start_date)
      ],
      'type' => 'required|in:' . implode(',', $validTypes),
      'academic_year' => 'required|string|max:9',
    ]);

    $overlapping = Term::where('school_id', auth()->user()->school_id)
      ->where('academic_year', $request->academic_year)
      ->where('id', '!=', $term->id)
      ->where(function ($query) use ($request) {
        $query->whereBetween('start_date', [$request->start_date, $request->end_date])
          ->orWhereBetween('end_date', [$request->start_date, $request->end_date]);
      })->exists();

    if ($overlapping) {
      return redirect()->back()->withErrors(['error' => 'The updated term dates overlap with an existing term in the same academic year.']);
    }

    // Saving the dates means someone has looked at them.
    $validatedData['is_provisional'] = false;
    $term->update($validatedData);

    return redirect()->back()->with('success', 'Term updated successfully!');
  }

  /** Keep a provisional term's copied dates as they are. */
  public function confirm(Term $term): RedirectResponse
  {
    abort_unless((int) $term->school_id === (int) auth()->user()->school_id, 404);

    if (!$term->is_provisional) {
      return redirect()->back()->with('info', $term->type . ' ' . $term->academic_year . ' is already confirmed.');
    }

    $term->forceFill(['is_provisional' => false])->save();

    return redirect()->back()->with('success', 'Dates for ' . $term->type . ' ' . $term->academic_year . ' confirmed.');
  }

  /**
   * Get term sync diagnostics - check what's out of sync
   */
  public function getDiagnostics(TermSyncService $syncService)
  {
    $school = auth()->user()->school;

    try {
      $diagnostics = $syncService->getDiagnostics($school);

      return response()->json([
        'success' => true,
        'diagnostics' => $diagnostics,
      ]);
    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Failed to get diagnostics: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Quick sync - just update students without creating fees
   * Use this for a fast fix when fees already exist
   */
  public function quickSync(TermSyncService $syncService)
  {
    $school = auth()->user()->school;
    if ($blocked = $this->reonboardingBlock($school)) {
      return $blocked;
    }

    try {
      $result = $syncService->quickSyncStudents($school);

      if ($result['success']) {
        return response()->json([
          'success' => true,
          'message' => "Quick sync completed. {$result['students_updated']} students updated to {$result['term']['name']}.",
        ]);
      } else {
        return response()->json([
          'success' => false,
          'message' => $result['error'],
        ], 400);
      }
    } catch (Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Quick sync failed: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Full comprehensive sync - update everything
   */
  public function fullSync(TermSyncService $syncService)
  {
    $school = auth()->user()->school;
    if ($blocked = $this->reonboardingBlock($school)) {
      return $blocked;
    }

    // Prevent spam
    $lockKey = "term_full_sync_lock_{$school->id}";
    if (Cache::has($lockKey)) {
      return response()->json([
        'success' => false,
        'message' => 'A sync is already in progress. Please wait.'
      ], 429);
    }

    Cache::put($lockKey, true, now()->addMinutes(5));

    try {
      $result = $syncService->syncAllToCurrentTerm($school);

      if ($result['success']) {
        $stats = $result['stats'];
        $messages = ["Full sync completed for {$result['term']['name']}:"];

        if ($stats['school_updated']) {
          $messages[] = "• School term reference updated";
        }
        if ($stats['students_synced'] > 0) {
          $messages[] = "• {$stats['students_synced']} students synced";
        }
        if ($stats['fees_processed'] > 0) {
          $messages[] = "• {$stats['fees_processed']} students have fees for current term";
        }
        if ($stats['fees_skipped_no_previous_term']) {
          $messages[] = "• ⚠ Fees processing skipped (no previous term found - first term scenario)";
        }
        if ($stats['fees_errors'] > 0) {
          $messages[] = "• ⚠ {$stats['fees_errors']} errors during fees processing";
        }

        return response()->json([
          'success' => true,
          'message' => implode(' ', $messages),
          'stats' => $stats,
        ]);
      } else {
        return response()->json([
          'success' => false,
          'message' => $result['error'],
        ], 400);
      }
    } catch (Exception $e) {
      Log::error('Full sync failed', [
        'school_id' => $school->id,
        'error' => $e->getMessage(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Full sync failed: ' . $e->getMessage()
      ], 500);
    } finally {
      Cache::forget($lockKey);
    }
  }

  /**
   * @throws Throwable
   */
  public function forceSetCurrent(Term $term, TermManagementService $termService, TermSyncService $syncService)
  {
    $school = auth()->user()->school;
    if ($blocked = $this->reonboardingBlock($school)) {
      return $blocked;
    }

    if ($term->school_id !== $school->id) {
      abort(403);
    }

    // Safety: Prevent spam (optional but good)
    $lockKey = "force_term_lock_{$school->id}";
    if (Cache::has($lockKey)) {
      return response()->json([
        'success' => false,
        'message' => 'A term override is already in progress. Please wait.'
      ], 429);
    }

    Cache::put($lockKey, true, now()->addMinutes(10));

    try {
      Log::warning('ADMIN OVERRIDE: Force setting term as current', [
        'user_id' => auth()->id(),
        'school_id' => $school->id,
        'term_id' => $term->id,
        'term' => "{$term->type} {$term->academic_year}",
      ]);

      // First, set the term as current
      Term::where('school_id', $school->id)->update(['is_current' => 0]);
      Term::where('id', $term->id)->update(['is_current' => 1]);

      // Now run comprehensive sync to handle students and fees
      $syncResult = $syncService->syncAllToCurrentTerm($school);

      // Also try the legacy sync for fees (for carry-forward logic)
      try {
        $termService->syncSchoolToTerm($school, $term);
      } catch (Throwable $e) {
        Log::warning('Legacy syncSchoolToTerm had an issue, but new sync completed', [
          'error' => $e->getMessage(),
        ]);
      }

      // Clear any stuck locks and caches
      Cache::forget("current_term_{$school->id}");
      Cache::forget("school:term:lock:{$school->id}");

      $stats = $syncResult['stats'] ?? [];
      $statsMessage = '';
      if (!empty($stats)) {
        $parts = [];
        if (!empty($stats['fee_structures_message'])) $parts[] = $stats['fee_structures_message'];
        if (($stats['students_synced'] ?? 0) > 0) $parts[] = "{$stats['students_synced']} students synced";
        if (($stats['fees_processed'] ?? 0) > 0) $parts[] = "{$stats['fees_processed']} students with fees";
        if ($stats['fees_skipped_no_previous_term'] ?? false) $parts[] = "Fees skipped (no previous term)";
        if (($stats['fees_errors'] ?? 0) > 0) $parts[] = "{$stats['fees_errors']} fees errors";
        if (!empty($parts)) {
          $statsMessage = ' • ' . implode(' • ', $parts);
        }
      }

      return response()->json([
        'success' => true,
        'message' => "{$term->type} {$term->academic_year} is now the current term.{$statsMessage}",
      ]);

    } catch (Exception $e) {
      Log::error('Force term override failed', [
        'user_id' => auth()->id(),
        'school_id' => $school->id,
        'term_id' => $term->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Override failed: ' . $e->getMessage()
      ], 500);
    } finally {
      Cache::forget($lockKey);
    }
  }
}
