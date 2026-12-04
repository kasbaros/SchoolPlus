<?php

namespace App\Http\Controllers\accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\accounting\ChartOfAccountsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ChartOfAccountsController extends Controller
{
  public function __construct(protected ChartOfAccountsService $coa)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;

    if (!Schema::hasTable('accounts')) {
      return view('content.accounting.chart-of-accounts', ['notReady' => true, 'groups' => [], 'all' => collect(), 'stats' => null, 'types' => Account::TYPES, 'canManage' => false, 'filters' => []]);
    }

    $all = $this->coa->forSchool($schoolId);
    $filters = [
      'search' => $request->filled('search') ? mb_substr(trim($request->input('search')), 0, 60) : null,
      'type' => isset(Account::TYPES[$request->input('type')]) ? $request->input('type') : null,
      'show_inactive' => $request->boolean('show_inactive'),
    ];

    $shown = $all;
    if (!$filters['show_inactive']) $shown = $shown->where('is_active', true);
    if ($filters['type']) $shown = $shown->where('type', $filters['type']);
    if ($filters['search']) {
      $s = mb_strtolower($filters['search']);
      $hit = $shown->filter(fn($a) => str_contains(mb_strtolower($a->name), $s) || str_starts_with($a->code, $s) || str_contains(mb_strtolower((string) $a->description), $s));
      // keep the parents of matches so the tree still reads
      $keep = $hit->pluck('id')->all();
      foreach ($hit as $a) {
        $p = $a->parent_id;
        while ($p && !in_array($p, $keep, true)) {
          $keep[] = $p;
          $p = optional($all->firstWhere('id', $p))->parent_id;
        }
      }
      $shown = $shown->whereIn('id', $keep);
    }

    $stats = [
      'total' => $all->count(),
      'active' => $all->where('is_active', true)->count(),
      'inactive' => $all->where('is_active', false)->count(),
      'custom' => $all->where('is_system', false)->count(),
      'by_type' => collect(Account::TYPES)->map(fn($l, $t) => $all->where('type', $t)->where('is_active', true)->count())->all(),
      'missing_defaults' => $this->missingDefaults($all),
    ];

    return view('content.accounting.chart-of-accounts', [
      'notReady' => false,
      'groups' => $this->coa->tree($shown),
      'all' => $all,
      'stats' => $stats,
      'types' => Account::TYPES,
      'filters' => $filters,
      'canManage' => auth()->user()->can('manage fee structures'),
    ]);
  }

  public function installDefaults()
  {
    $user = auth()->user();
    $n = $this->coa->installDefaults((int) $user->school_id, $user->id);
    return back()->with($n ? 'success' : 'status', $n ? "Added $n standard accounts to your chart." : 'Your chart already has every standard account.');
  }

  public function store(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    $data = $this->validated($request, $schoolId);
    $data += ['school_id' => $schoolId, 'is_system' => false, 'is_active' => true, 'created_by' => auth()->id()];
    $a = Account::create($data);
    return redirect()->route('accounting.chart-of-accounts', ['highlight' => $a->id])
      ->with('success', "Account {$a->code} · {$a->name} added.");
  }

  public function update(Request $request, int $account)
  {
    $schoolId = (int) auth()->user()->school_id;
    $a = Account::forSchool($schoolId)->findOrFail($account);
    $data = $this->validated($request, $schoolId, $a);

    if ($a->is_system) {
      unset($data['code'], $data['type']);
    } elseif ($data['type'] !== $a->type && $a->children()->exists()) {
      return back()->withInput()->with('error', 'Move or remove the accounts under ' . $a->name . ' before changing its type.');
    }

    $a->update($data);
    return redirect()->route('accounting.chart-of-accounts', ['highlight' => $a->id])
      ->with('success', "Account {$a->code} · {$a->name} updated.");
  }

  public function toggle(int $account)
  {
    $a = Account::forSchool((int) auth()->user()->school_id)->findOrFail($account);
    if ($a->is_active && $a->children()->where('is_active', true)->exists()) {
      return back()->with('error', "Deactivate the accounts under {$a->name} first.");
    }
    $a->update(['is_active' => !$a->is_active]);
    return back()->with('success', "{$a->code} · {$a->name} is now " . ($a->is_active ? 'active.' : 'inactive.'));
  }

  public function destroy(int $account)
  {
    $a = Account::forSchool((int) auth()->user()->school_id)->findOrFail($account);
    if ($a->is_system) {
      return back()->with('error', 'Standard accounts can\'t be deleted. Deactivate it instead.');
    }
    if ($a->children()->exists()) {
      return back()->with('error', "Move or remove the accounts under {$a->name} first.");
    }
    $a->delete();
    return back()->with('success', "{$a->code} · {$a->name} deleted.");
  }

  protected function validated(Request $request, int $schoolId, ?Account $current = null): array
  {
    $data = $request->validate([
      'code' => ['required', 'regex:/^[0-9]{3,6}$/',
        Rule::unique('accounts', 'code')->where('school_id', $schoolId)->ignore($current?->id)],
      'name' => ['required', 'string', 'max:120'],
      'type' => ['required', Rule::in(array_keys(Account::TYPES))],
      'parent_id' => ['nullable', 'integer'],
      'normal_balance' => ['nullable', Rule::in(['debit', 'credit'])],
      'description' => ['nullable', 'string', 'max:255'],
    ], [
      'code.regex' => 'Use 3 to 6 digits for the code, for example 1050.',
      'code.unique' => 'Another account already uses this code (deleted accounts keep their codes).',
    ]);

    $type = $current?->is_system ? $current->type : $data['type'];

    if (!empty($data['parent_id'])) {
      $parent = Account::forSchool($schoolId)->find($data['parent_id']);
      $blocked = $current ? $current->selfAndDescendantIds() : [];
      if (!$parent || in_array($parent->id, $blocked, true)) {
        throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => 'Pick a different parent account.']);
      }
      if ($parent->type !== $type) {
        throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => 'The parent must be of the same type (' . Account::TYPES[$type] . ').']);
      }
    } else {
      $data['parent_id'] = null;
    }

    $data['normal_balance'] = $data['normal_balance'] ?? Account::NORMAL_BALANCE[$type];
    return $data;
  }

  protected function missingDefaults($all): int
  {
    $codes = $all->pluck('code')->flip();
    $n = 0;
    foreach (ChartOfAccountsService::DEFAULTS as $row) {
      if (!isset($codes[$row[0]])) $n++;
      foreach ($row[4] ?? [] as $c) if (!isset($codes[$c[0]])) $n++;
    }
    return $n;
  }
}
