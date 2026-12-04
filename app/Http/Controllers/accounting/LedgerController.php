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
    ]);
  }

  public function ledger(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    if (!$this->ready()) {
      return view('content.accounting.ledger', ['notReady' => true]);
    }

    $accounts = $this->journal->postableAccounts($schoolId);
    $account = $request->filled('account')
      ? Account::withTrashed()->forSchool($schoolId)->find((int) $request->input('account'))
      : null;

    $terms = $this->ledger->terms($schoolId);
    $term = $request->filled('term') ? $terms->firstWhere('id', (int) $request->input('term')) : null;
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

    return view('content.accounting.ledger', [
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
