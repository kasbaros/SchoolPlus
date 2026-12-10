<?php

namespace App\Http\Controllers\accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\accounting\JournalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class JournalController extends Controller
{
  public function __construct(protected JournalService $journal)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;

    if (!$this->ready()) {
      return view('content.accounting.journal', ['notReady' => true]);
    }

    $date = function ($v) {
      try {
        return $v ? Carbon::parse($v)->toDateString() : null;
      } catch (\Throwable) {
        return null;
      }
    };

    $filters = [
      'status' => isset(JournalEntry::STATUSES[$request->input('status')]) ? $request->input('status') : null,
      // Fee entries (one per statement line) are many, so by default the list shows everything else.
      'source' => ($src = (string) $request->input('source', 'not_fees')) === 'not_fees' || isset(JournalEntry::SOURCES[$src]) ? $src : null,
      'from' => $date($request->input('from')),
      'to' => $date($request->input('to')),
      'account_id' => $request->filled('account_id') ? (int) $request->input('account_id') : null,
      'search' => $request->filled('search') ? mb_substr(trim($request->input('search')), 0, 60) : null,
    ];

    return view('content.accounting.journal', [
      'notReady' => false,
      'filters' => $filters,
      'entries' => $this->journal->list($schoolId, $filters),
      'summary' => $this->journal->summary($schoolId, $filters),
      'accounts' => $this->journal->postableAccounts($schoolId),
      'hasAccounts' => Account::forSchool($schoolId)->exists(),
      'canManage' => auth()->user()->can('manage fee structures'),
    ]);
  }

  public function show(int $entry)
  {
    abort_unless($this->ready(), 404);
    $entry = $this->find($entry)->load(['lines.account', 'lines.student', 'term', 'creator:id,name', 'poster:id,name', 'reverses', 'reversedBy']);

    return view('content.accounting.journal-entry', [
      'entry' => $entry,
      'termLabel' => JournalService::termLabel($entry->term),
      'canManage' => auth()->user()->can('manage fee structures'),
    ]);
  }

  public function create()
  {
    abort_unless($this->ready(), 404);
    return $this->form(null);
  }

  public function edit(int $entry)
  {
    abort_unless($this->ready(), 404);
    $entry = $this->find($entry)->load('lines');
    if (!$entry->isDraft()) {
      return redirect()->route('accounting.journal.show', $entry->id)->with('error', 'Posted entries cannot be edited. Reverse it and post a corrected entry.');
    }
    return $this->form($entry);
  }

  public function store(Request $request)
  {
    return $this->save($request, null);
  }

  public function update(Request $request, int $entry)
  {
    return $this->save($request, $this->find($entry));
  }

  public function post(int $entry)
  {
    $entry = $this->find($entry)->load('lines');
    $this->journal->post($entry, auth()->id());
    return redirect()->route('accounting.journal.show', $entry->id)->with('success', "{$entry->entry_no} posted.");
  }

  public function reverse(Request $request, int $entry)
  {
    $entry = $this->find($entry)->load('lines');
    $data = $request->validate([
      'reverse_date' => ['required', 'date'],
      'reason' => ['nullable', 'string', 'max:150'],
    ], ['reverse_date.required' => 'Choose the date for the reversal.']);

    $reversal = $this->journal->reverse($entry, auth()->id(), $data['reverse_date'], $data['reason'] ?? null);
    return redirect()->route('accounting.journal.show', $reversal->id)
      ->with('success', "{$entry->entry_no} reversed by {$reversal->entry_no}.");
  }

  public function destroy(int $entry)
  {
    $entry = $this->find($entry);
    $no = $entry->entry_no;
    $this->journal->deleteDraft($entry);
    return redirect()->route('accounting.journal')->with('success', "Draft $no deleted.");
  }

  protected function save(Request $request, ?JournalEntry $entry)
  {
    $data = $request->validate([
      'entry_date' => ['required', 'date'],
      'memo' => ['required', 'string', 'max:255'],
      'reference' => ['nullable', 'string', 'max:60'],
      'lines' => ['required', 'array', 'max:60'],
      'lines.*.account_id' => ['nullable', 'integer'],
      'lines.*.debit' => ['nullable', 'string', 'max:20'],
      'lines.*.credit' => ['nullable', 'string', 'max:20'],
      'lines.*.memo' => ['nullable', 'string', 'max:255'],
      'action' => ['nullable', 'in:draft,post'],
    ], [
      'entry_date.required' => 'Choose the entry date.',
      'memo.required' => 'Describe what this entry is for.',
    ]);

    $post = ($data['action'] ?? 'draft') === 'post';
    $saved = $this->journal->saveDraft((int) auth()->user()->school_id, auth()->id(), $data, $entry, $post);

    return redirect()->route('accounting.journal.show', $saved->id)
      ->with('success', $post ? "{$saved->entry_no} posted." : "Draft {$saved->entry_no} saved.");
  }

  protected function form(?JournalEntry $entry)
  {
    $schoolId = (int) auth()->user()->school_id;
    $accounts = $this->journal->postableAccounts($schoolId);

    $lines = old('lines', $entry
      ? $entry->lines->map(fn($l) => [
        'account_id' => $l->account_id,
        'debit' => (float) $l->debit ? rtrim(rtrim(number_format((float) $l->debit, 2, '.', ''), '0'), '.') : '',
        'credit' => (float) $l->credit ? rtrim(rtrim(number_format((float) $l->credit, 2, '.', ''), '0'), '.') : '',
        'memo' => $l->memo,
      ])->all()
      : []);
    while (count($lines) < 2) {
      $lines[] = ['account_id' => '', 'debit' => '', 'credit' => '', 'memo' => ''];
    }

    // Accounts that hold money: everything under the "Cash and bank" group (1000) plus any 10xx asset.
    $cashGroup = Account::forSchool($schoolId)->where('code', '1000')->first();
    $cashTree = $cashGroup ? $cashGroup->selfAndDescendantIds() : [];
    $cashIds = $accounts->filter(fn($a) => in_array($a->id, $cashTree)
      || ($a->type === 'asset' && preg_match('/^10\d\d$/', (string) $a->code)))->pluck('id')->values()->all();

    return view('content.accounting.journal-form', [
      'entry' => $entry,
      'accounts' => $accounts,
      'cashIds' => $cashIds,
      'groups' => $accounts->groupBy('type'),
      'types' => Account::TYPES,
      'lines' => array_values($lines),
      'nextNo' => $entry?->entry_no ?? $this->journal->nextNumber($schoolId),
    ]);
  }

  protected function find(int $id): JournalEntry
  {
    return JournalEntry::forSchool((int) auth()->user()->school_id)->findOrFail($id);
  }

  protected function ready(): bool
  {
    return Schema::hasTable('journal_entries') && Schema::hasTable('journal_lines');
  }
}
