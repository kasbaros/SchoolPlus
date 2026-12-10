<?php

namespace App\Http\Controllers\accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Term;
use App\Services\accounting\GlPostingService;
use App\Services\accounting\JournalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use App\Jobs\GlLedgerJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ledger setup: start the books on a date with opening balances, choose which
 * account each fee event posts to, and see whether the books agree with the
 * student statements.
 */
class GlSetupController extends Controller
{
  public function __construct(private GlPostingService $gl, private JournalService $journal)
  {
  }

  public function show(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    if (!GlPostingService::available()) {
      return view('content.accounting.gl-setup', ['notReady' => true]);
    }

    // Background setup work: show its result once, then clear it.
    $job = Cache::get(GlLedgerJob::statusKey($schoolId));
    if ($job && !GlLedgerJob::isRunning($job) && in_array($job['state'] ?? null, ['done', 'failed'], true)) {
      if (!empty($job['message'])) {
        session()->now($job['state'] === 'done' ? 'success' : 'error', $job['message']);
      }
      Cache::forget(GlLedgerJob::statusKey($schoolId));
      $job = null;
    }

    $setting = $this->gl->settings($schoolId);
    $running = (bool) $setting?->enabled;
    $postable = $this->journal->postableAccounts($schoolId);
    $map = $this->gl->accountMap($schoolId);

    $data = [
      'notReady' => false,
      'running' => $running,
      'setting' => $setting,
      'hasAccounts' => Account::forSchool($schoolId)->exists(),
      'postable' => $postable,
      'map' => $map,
      'missing' => $this->gl->missingRoles($schoolId),
      'roles' => GlPostingService::ROLES,
    ];

    if (!$running) {
      $start = $this->date($request->input('start')) ?? $this->defaultStart($schoolId);
      $cashIds = collect($map)->only(['pay_cash', 'pay_bank', 'pay_sacco', 'pay_msacco', 'pay_bulk', 'pay_other'])->filter()->unique()->values();

      return view('content.accounting.gl-setup', $data + [
        'start' => $start,
        // Working out the opening balances recalculates every student, so it runs in the
        // background (GlLedgerJob); the page only shows the last result.
        'preview' => Cache::get(GlLedgerJob::previewKey($schoolId, $start)),
        'job' => $job,
        'studentCount' => DB::table('students')->where('school_id', $schoolId)->count(),
        'cashAccounts' => $postable->whereIn('id', $cashIds->all())->values(),
        'terms' => Term::withoutGlobalScopes()->where('school_id', $schoolId)->orderByDesc('start_date')->limit(6)->get(['id', 'type', 'academic_year', 'start_date']),
      ]);
    }

    return view('content.accounting.gl-setup', $data + [
      'check' => $this->gl->check($schoolId),
      'review' => $this->gl->reviewLines($schoolId, 25),
      'autoCount' => JournalEntry::forSchool($schoolId)->where('source_type', GlPostingService::SOURCE)->count(),
      'opening' => $setting->opening_entry_id ? JournalEntry::forSchool($schoolId)->with('lines.account')->find($setting->opening_entry_id) : null,
    ]);
  }

  public function start(Request $request): RedirectResponse
  {
    $schoolId = (int) auth()->user()->school_id;
    $data = $request->validate([
      'start_date' => 'required|date|before_or_equal:' . now()->addYear()->toDateString(),
      'accounts' => 'array',
      'accounts.*' => 'nullable|integer',
      'cash' => 'array',
      'cash.*' => 'nullable|numeric|between:-100000000000,100000000000',
    ], ['start_date.required' => 'Choose the date the books start.']);

    $postable = $this->journal->postableAccounts($schoolId)->pluck('id')->all();
    $accounts = $this->cleanAccounts($data['accounts'] ?? [], $postable);
    $cash = collect($data['cash'] ?? [])->filter(fn ($v, $id) => in_array((int) $id, $postable, true) && (float) $v != 0)
      ->mapWithKeys(fn ($v, $id) => [(int) $id => (float) $v])->all();

    if ($this->gl->settings($schoolId)?->enabled) {
      return redirect()->route('accounting.gl-setup')->with('error', 'The books have already started for this school.');
    }
    if ($missing = $this->gl->missingRoles($schoolId, $accounts)) {
      return back()->withInput()->with('error', 'Choose an account for: ' . implode(', ', array_map(fn ($r) => GlPostingService::ROLES[$r][1], $missing)) . '.');
    }

    $start = Carbon::parse($data['start_date'])->toDateString();
    if (!GlLedgerJob::enqueue($schoolId, 'start', $start, $accounts, $cash, (int) auth()->id())) {
      return back()->with('error', 'Setup work is already running for this school. Wait for it to finish.');
    }

    return redirect()->route('accounting.gl-setup', ['start' => $start]);
  }

  /** Work out the opening balances for a date, in the background. */
  public function preview(Request $request): RedirectResponse
  {
    $schoolId = (int) auth()->user()->school_id;
    $start = $this->date($request->input('start_date')) ?? $this->defaultStart($schoolId);
    if (!GlLedgerJob::enqueue($schoolId, 'preview', $start)) {
      return back()->with('error', 'Setup work is already running for this school. Wait for it to finish.');
    }

    return redirect()->route('accounting.gl-setup', ['start' => $start]);
  }

  public function updateAccounts(Request $request): RedirectResponse
  {
    $schoolId = (int) auth()->user()->school_id;
    $setting = $this->gl->settings($schoolId);
    abort_unless($setting && $setting->enabled, 404);

    $data = $request->validate(['accounts' => 'required|array', 'accounts.*' => 'nullable|integer']);
    $postable = $this->journal->postableAccounts($schoolId)->pluck('id')->all();
    $accounts = $this->cleanAccounts($data['accounts'], $postable);
    if ($missing = $this->gl->missingRoles($schoolId, $accounts)) {
      return back()->with('error', 'Choose an account for: ' . implode(', ', array_map(fn ($r) => GlPostingService::ROLES[$r][1], $missing)) . '.');
    }
    $setting->update(['accounts' => $accounts]);

    return back()->with('success', 'Accounts saved. They apply to fees posted from now on; earlier entries keep their accounts.');
  }

  public function postNow(): RedirectResponse
  {
    $schoolId = (int) auth()->user()->school_id;
    @set_time_limit(600);
    try {
      $r = $this->gl->postPending($schoolId, false, (int) auth()->id());
    } catch (RuntimeException $e) {
      return back()->with('error', $e->getMessage());
    }

    return back()->with('success', $r['posted']
      ? sprintf('%s fee %s posted to the ledger.', number_format($r['posted']), $r['posted'] === 1 ? 'line' : 'lines')
      : 'Nothing was waiting. The ledger is up to date.');
  }

  private function cleanAccounts(array $in, array $postable): array
  {
    $out = [];
    foreach (GlPostingService::ROLES as $role => $_) {
      $id = (int) ($in[$role] ?? 0);
      if ($id && in_array($id, $postable, true)) {
        $out[$role] = $id;
      }
    }

    return $out;
  }

  private function defaultStart(int $schoolId): string
  {
    $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)
      ->whereDate('start_date', '<=', now())->orderByDesc('start_date')->first();

    return $term ? Carbon::parse($term->start_date)->toDateString() : now()->toDateString();
  }

  private function date($v): ?string
  {
    try {
      return $v ? Carbon::parse($v)->toDateString() : null;
    } catch (\Throwable) {
      return null;
    }
  }
}
