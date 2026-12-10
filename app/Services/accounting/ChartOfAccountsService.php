<?php

namespace App\Services\accounting;

use App\Models\Account;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsService
{
  /**
   * Default chart for a Ugandan school. Codes: 1xxx assets, 2xxx liabilities,
   * 3xxx equity, 4xxx income, 5xxx expenses. A "children" key makes a header account.
   */
  public const DEFAULTS = [
    ['1000', 'Cash and bank', 'asset', 'Money the school holds, by where it sits.', [
      ['1010', 'Cash on hand', 'Cash collected at the bursar\'s office.'],
      ['1020', 'Bank account', 'Fees paid into the school\'s bank account.'],
      ['1030', 'Mobile money', 'Fees collected through mobile money.'],
      ['1040', 'Sacco account', 'Fees received through the Sacco.'],
    ]],
    ['1100', 'Student fees receivable', 'asset', 'Fees billed to students and not yet paid.'],
    ['1200', 'Prepaid expenses', 'asset', 'Costs paid in advance, such as insurance.'],
    ['1500', 'Fixed assets', 'asset', 'Long-term property and equipment.', [
      ['1510', 'Land and buildings', null],
      ['1520', 'Furniture and equipment', null],
      ['1530', 'Motor vehicles', null],
    ]],
    ['2000', 'Accounts payable', 'liability', 'Bills owed to suppliers.'],
    ['2100', 'Student prepayments', 'liability', 'Fees paid ahead of billing, carried to the next term.'],
    ['2150', 'Sponsor funds held', 'liability', 'Money received from sponsors and not yet given to students as aid.'],
    ['2200', 'Accrued expenses', 'liability', 'Costs incurred and not yet paid.'],
    ['2300', 'PAYE and NSSF payable', 'liability', 'Staff tax and social security held for remittance.'],
    ['2400', 'Loans', 'liability', 'Borrowing from banks or Saccos.'],
    ['3000', 'Accumulated fund', 'equity', 'The school\'s net worth built up over time.'],
    ['3100', 'Current year surplus', 'equity', 'Income less expenses for the year.'],
    ['3200', 'Opening balance equity', 'equity', 'Balances brought in when the books start.'],
    ['4000', 'Fee income', 'income', 'Fees billed to students.', [
      ['4010', 'Tuition fees', null],
      ['4020', 'Boarding fees', null],
      ['4030', 'Other fees', 'Uniform, transport, meals and similar charges.'],
    ]],
    ['4100', 'Bursaries and waivers', 'income', 'Fees forgiven. Reduces fee income, so it runs on the debit side.', null, 'debit'],
    ['4200', 'Other income', 'income', 'Donations, hire of facilities and other receipts.'],
    ['5000', 'Salaries and wages', 'expense', 'Teaching and support staff pay.'],
    ['5100', 'Teaching materials', 'expense', null],
    ['5200', 'Food and catering', 'expense', null],
    ['5300', 'Utilities', 'expense', 'Power, water and internet.'],
    ['5400', 'Repairs and maintenance', 'expense', null],
    ['5500', 'Transport', 'expense', null],
    ['5600', 'Administration', 'expense', 'Stationery, printing and office costs.'],
    ['5700', 'Bank and mobile money charges', 'expense', null],
    ['5800', 'Depreciation', 'expense', null],
  ];

  public function forSchool(int $schoolId): Collection
  {
    return Account::forSchool($schoolId)->orderBy('code')->get();
  }

  /**
   * Accounts grouped by type, each group a flat list in tree order with a depth.
   *
   * @return array<string, array{label:string, accounts:array, active:int, total:int}>
   */
  public function tree(Collection $accounts): array
  {
    $byParent = $accounts->groupBy(fn($a) => $a->parent_id ?? 0);
    $groups = [];
    foreach (Account::TYPES as $type => $label) {
      $roots = $accounts->filter(fn($a) => $a->type === $type && (!$a->parent_id || !$accounts->contains('id', $a->parent_id)));
      $flat = [];
      $walk = function ($nodes, $depth) use (&$walk, &$flat, $byParent) {
        foreach ($nodes->sortBy('code') as $n) {
          $n->depth = $depth;
          $n->child_count = isset($byParent[$n->id]) ? $byParent[$n->id]->count() : 0;
          $flat[] = $n;
          if (isset($byParent[$n->id]) && $depth < 6) $walk($byParent[$n->id], $depth + 1);
        }
      };
      $walk($roots, 0);
      $groups[$type] = [
        'label' => $label,
        'accounts' => $flat,
        'total' => count($flat),
        'active' => count(array_filter($flat, fn($a) => $a->is_active)),
      ];
    }
    return $groups;
  }

  /** Adds any default accounts the school is missing. Returns how many were created. */
  public function installDefaults(int $schoolId, ?int $userId): int
  {
    return DB::transaction(function () use ($schoolId, $userId) {
      $existing = Account::forSchool($schoolId)->withTrashed()->pluck('id', 'code');
      $created = 0;
      $make = function ($code, $name, $type, $desc, $parentId, $normal = null) use ($schoolId, $userId, &$existing, &$created) {
        if (isset($existing[$code])) return $existing[$code];
        $a = Account::create([
          'school_id' => $schoolId, 'code' => $code, 'name' => $name, 'type' => $type,
          'parent_id' => $parentId, 'normal_balance' => $normal ?? Account::NORMAL_BALANCE[$type],
          'description' => $desc, 'is_system' => true, 'is_active' => true, 'created_by' => $userId,
        ]);
        $created++;
        return $existing[$code] = $a->id;
      };
      foreach (self::DEFAULTS as $row) {
        [$code, $name, $type, $desc] = $row;
        $parentId = $make($code, $name, $type, $desc, null, $row[5] ?? null);
        foreach ($row[4] ?? [] as [$cCode, $cName, $cDesc]) {
          $make($cCode, $cName, $type, $cDesc, $parentId);
        }
      }
      return $created;
    });
  }
}
