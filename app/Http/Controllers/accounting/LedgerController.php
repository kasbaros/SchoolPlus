<?php

namespace App\Http\Controllers\accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\accounting\JournalService;
use App\Services\accounting\LedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LedgerController extends Controller
{
  public function __construct(protected LedgerService $ledger, protected JournalService $journal)
  {
  }

  public function trialBalance(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    if (!$this->ready()) {
      return view('content.accounting.trial-balance', ['notReady' => true]);
    }

    $terms = $this->ledger->terms($schoolId);
    $term = $request->filled('term') ? $terms->firstWhere('id', (int) $request->input('term')) : null;
    $asOf = $term ? Carbon::parse($term->end_date)->toDateString() : ($this->date($request->input('as_of')) ?? now()->toDateString());
    $hideZero = $request->input('zero') !== 'show';

    return view('content.accounting.trial-balance', [
      'notReady' => false,
      'asOf' => $asOf,
      'term' => $term,
      'terms' => $terms,
      'hideZero' => $hideZero,
      'tb' => $this->ledger->trialBalance($schoolId, $asOf, $hideZero),
      'hasAccounts' => Account::forSchool($schoolId)->exists(),
      'glCheck' => \App\Services\accounting\GlPostingService::available() ? app(\App\Services\accounting\GlPostingService::class)->check($schoolId) : null,
    ]);
  }

  public function ledger(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    if (!$this->ready()) {
      return view('content.accounting.ledger', ['notReady' => true]);
    }

    $accounts = $this->journal->postableAccounts($schoolId);
    // No account chosen, or "all": the general ledger across every account.
    $all = !$request->filled('account') || $request->input('account') === 'all';
    $account = $all ? null : Account::withTrashed()->forSchool($schoolId)->find((int) $request->input('account'));
    $all = $all || !$account;
    $full = $all && $request->boolean('full');

    $terms = $this->ledger->terms($schoolId);
    $term = $request->filled('term') ? $terms->firstWhere('id', (int) $request->input('term')) : null;
    [$from, $to] = $this->period($request, $term);

    if ($all) {
      return view('content.accounting.ledger', [
        'notReady' => false,
        'accounts' => $accounts,
        'account' => null,
        'all' => true,
        'full' => $full,
        'from' => $from,
        'to' => $to,
        'term' => $term,
        'terms' => $terms,
        'gl' => $full ? $this->ledger->detail($schoolId, $from, $to) : $this->ledger->summary($schoolId, $from, $to),
      ]);
    }

    return view('content.accounting.ledger', [
      'all' => false,
      'full' => false,
      'notReady' => false,
      'accounts' => $accounts,
      'account' => $account,
      'from' => $from,
      'to' => $to,
      'term' => $term,
      'terms' => $terms,
      'data' => $account ? $this->ledger->ledger($schoolId, $account, $from, $to, (int) $request->input('page', 1)) : null,
    ]);
  }

  /**
   * One page of an account's lines for the general ledger, as table rows. The page
   * opens an account in place and loads more as asked, with the running balance
   * carried across pages.
   */
  public function lines(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    abort_unless($this->ready(), 404);
    $account = Account::withTrashed()->forSchool($schoolId)->findOrFail((int) $request->input('account'));
    $terms = $this->ledger->terms($schoolId);
    $term = $request->filled('term') ? $terms->firstWhere('id', (int) $request->input('term')) : null;
    [$from, $to] = $this->period($request, $term);

    $data = $this->ledger->ledger($schoolId, $account, $from, $to, max(1, (int) $request->input('page', 1)));
    $rows = $data['rows'];

    return response()->json([
      'html' => view('content.accounting._gl-lines', ['rows' => $rows, 'first' => $rows->onFirstPage(), 'carry' => $data['carry']])->render(),
      'shown' => $rows->lastItem() ?? 0,
      'total' => $rows->total(),
      'next' => $rows->hasMorePages() ? $rows->currentPage() + 1 : null,
    ]);
  }

  /** The whole general ledger as a spreadsheet: every account, every line. */
  public function export(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    abort_unless($this->ready(), 404);
    $terms = $this->ledger->terms($schoolId);
    $term = $request->filled('term') ? $terms->firstWhere('id', (int) $request->input('term')) : null;
    [$from, $to] = $this->period($request, $term);

    $export = new \App\Exports\GeneralLedgerExport($this->ledger->detail($schoolId, $from, $to), $from, $to, (string) (auth()->user()->school->name ?? ''));
    $name = 'general-ledger-' . ($from ?: 'start') . '-to-' . $to . '.xlsx';

    return response()->streamDownload(fn() => $export->write('php://output'), $name, [
      'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
  }

  /** @return array{0: ?string, 1: string} */
  protected function period(Request $request, $term): array
  {
    if ($term) {
      $from = Carbon::parse($term->start_date)->toDateString();
      $to = Carbon::parse($term->end_date)->toDateString();
    } else {
      $from = $this->date($request->input('from'));
      $to = $this->date($request->input('to')) ?? now()->toDateString();
    }
    if ($from && $from > $to) {
      [$from, $to] = [$to, $from];
    }

    return [$from, $to];
  }

  protected function date($v): ?string
  {
    try {
      return $v ? Carbon::parse($v)->toDateString() : null;
    } catch (\Throwable) {
      return null;
    }
  }

  protected function ready(): bool
  {
    return Schema::hasTable('journal_entries') && Schema::hasTable('journal_lines');
  }
}
