@php
  use App\Models\StudentStatement;
  use Carbon\Carbon;

  $queryParams = [
      'date_from' => request('date_from'),
      'date_to' => request('date_to'),
      'transaction_type' => request('transaction_type'),
      'term' => request('term'),
  ];

  /*
   * Display-only ledger. One read query; nothing is written here.
   * Balance = running sum of debits minus credits ordered by (date, id).
   * Carry-forward (TERM_TRANSITION) rows are not counted: the old balance
   * is already in the running sum, so they are shown as a "brought forward" line.
   * Credits that only consume an earlier overpayment (EXCESS_APPLICATION / EXCESS_USED)
   * are shown but not counted, because the overpayment itself was already counted.
   * An opening-balance row (TERM_INITIAL_*) restates the whole balance at that point:
   * it already includes anything owed before it, so it resets the running balance
   * instead of adding to it (the stored balance on every such row equals its amount).
   * An overpayment is stored as two rows (<REF> and <REF>_EXCESS); they are one payment.
   * Re-onboarding: the school confirmed the balance when it came back, so its carry-forward
   * row restates the balance instead of repeating it, and the credits it wrote are real credits.
   */
  $isAdmin = auth()->user()?->hasRole(['admin', 'setup_assistant']) ?? false;
  $terms = $terms->where('school_id', $student->school_id);
  $termMap = $terms->keyBy('id');
  $currentTerm = app(\App\Services\fees\FeesCalculationService::class)->getCurrentTerm((int) $student->school_id);

  $fDateFrom = request('date_from');
  $fDateTo = request('date_to');
  $fType = request('transaction_type');
  $fTerm = request('term');
  $rowFiltersActive = filled($fDateFrom) || filled($fDateTo) || filled($fType);
  $anyFilterActive = $rowFiltersActive || filled($fTerm);

  $ledgerRows = StudentStatement::where('student_id', $student->id)
      ->orderBy('transaction_date')
      ->orderBy('id')
      ->get();
  // The balance the rest of the system uses: the latest stored row, before the rows are regrouped for reading.
  $storedRow = $ledgerRows->last();
  $reonboardNote = \App\Services\term\ReonboardingImportService::CARRIED_IN;

  $toDate = function ($value) {
      if ($value instanceof \DateTimeInterface) return Carbon::instance($value);
      try { return $value ? Carbon::parse($value) : null; } catch (\Throwable $e) { return null; }
  };

  $classify = function ($row) {
      $ref = (string) $row->reference;
      $credit = $row->transaction_type === 'credit';
      if (str_starts_with($ref, 'TERM_TRANSITION')) return 'bf';
      if ($credit && str_starts_with((string) $row->description, 'Credit confirmed at re-onboarding')) return 'credit';
      if (!$credit && str_starts_with($ref, 'TERM_INITIAL')) return 'opening';
      if ($credit && (str_starts_with($ref, 'EXCESS_APPLICATION') || str_starts_with($ref, 'EXCESS_USED'))) return 'applied';
      if (preg_match('/^(FEES_STRUCTURE_ADJUSTMENT_|FEES_ADJUSTMENT_|BULK_FEES_ADJUSTMENT_|CUSTOM_ADJUSTMENT_|BULK_ADJUSTMENT_)/', $ref)) return 'adjustment';
      if (!$credit) return 'charge';
      if (str_starts_with($ref, 'EXCESS_CREATED')) return 'credit';
      return 'payment';
  };

  $labelFor = function ($row, $kind) {
      $ref = (string) $row->reference;
      $credit = $row->transaction_type === 'credit';
      return match (true) {
          $kind === 'bf' => 'Balance brought forward (as recorded)',
          $kind === 'opening' => 'Opening balance for this term',
          $kind === 'applied' => 'Earlier overpayment applied',
          $kind === 'adjustment' => $credit ? 'Fees reduced' : 'Fees increased',
          $kind === 'credit' => 'Credit added',
          str_starts_with($ref, 'TERM_FEES') || str_starts_with($ref, 'TERM_INITIAL') => 'Term fees',
          str_starts_with($ref, 'BULK_UPLOAD_FEES') => 'Fees (uploaded)',
          str_starts_with($ref, 'FEES RECORDED AFTER SINGLE STUDENT CREATION') => 'Opening fees',
          $kind === 'payment' && str_ends_with($ref, '_EXCESS') => 'Payment (overpaid part)',
          $kind === 'payment' => 'Payment received',
          default => 'Charge',
      };
  };

  // Read each term top-down the way a parent would: carry-forward, then the term's fees,
  // then payments and changes by date. Money paid before the term started is placed
  // after the fees it went towards (and marked as paid early) instead of above them.
  $termStartFor = function ($termId) use ($termMap, $toDate) {
      $t = $termId ? $termMap->get($termId) : null;
      return $t && $t->start_date ? $toDate($t->getRawOriginal('start_date'))?->startOfDay() : null;
  };
  $isTermFeeRow = fn ($row) => $row->transaction_type !== 'credit'
      && (str_starts_with((string) $row->reference, 'TERM_FEES') || str_starts_with((string) $row->reference, 'TERM_INITIAL'));
  $ledgerRows = $ledgerRows->values()
      ->groupBy(fn ($row) => $row->term_id ?: 'none', true)
      ->flatMap(function ($rows, $key) use ($termStartFor, $toDate, $classify, $isTermFeeRow) {
          $start = $termStartFor($key === 'none' ? null : $key);
          return $rows->sortBy(function ($row, $i) use ($start, $toDate, $classify, $isTermFeeRow) {
              $d = $toDate($row->transaction_date);
              $effective = $d && $start && $d->lt($start) ? $start : $d;
              return sprintf('%d|%s|%d|%08d', $classify($row) === 'bf' ? 0 : 1,
                  $effective ? $effective->format('Ymd') : '00000000', $isTermFeeRow($row) ? 0 : 1, $i);
          });
      })->values();

  $groups = [];
  $running = 0.0;
  $totals = ['charged' => 0.0, 'paid' => 0.0, 'credited' => 0.0];
  $lastPayment = null;

  // Receipts for the payment lines shown (a payment's _EXCESS split shares its receipt).
  $receiptFor = [];
  if (\App\Services\receipts\ReceiptService::enabled() && auth()->user()?->can('print receipts')) {
      $lineIds = collect($ledgerRows)->pluck('id')->filter()->all();
      foreach (\App\Models\Receipt::whereIn('statement_id', $lineIds)->orWhereIn('excess_statement_id', $lineIds)->get(['id', 'number', 'status', 'statement_id', 'excess_statement_id']) as $rc) {
          $receiptFor[$rc->statement_id] = $rc;
          if ($rc->excess_statement_id) {
              $receiptFor[$rc->excess_statement_id] = $rc;
          }
      }
  }
  $canPrintReceipts = auth()->user()?->can('print receipts') && \App\Services\receipts\ReceiptService::enabled();

  foreach ($ledgerRows as $row) {
      $kind = $classify($row);
      $key = $row->term_id ?: 'none';
      $date = $toDate($row->transaction_date);
      $amount = (float) $row->amount;

      if (!isset($groups[$key])) {
          $groups[$key] = [
              'key' => $key,
              'term' => $row->term_id ? $termMap->get($row->term_id) : null,
              'opening' => $running,
              'closing' => $running,
              'recordedBf' => null,
              'restated' => false,
              'replacedBalance' => null,
              'rows' => [],
              'charged' => 0.0, 'paid' => 0.0, 'credited' => 0.0,
              'from' => $date, 'to' => $date,
          ];
      }
      $g = &$groups[$key];
      $g['to'] = $date ?? $g['to'];
      $termStart = $termStartFor($row->term_id);

      $counted = !in_array($kind, ['bf', 'applied'], true);
      $replaced = null;
      if ($kind === 'bf' && trim((string) $row->description) === $reonboardNote) {
          // Balance confirmed by the school at re-onboarding: it replaces what the old ledger says.
          $g['restated'] = true;
          $g['replacedBalance'] = $running;
          $totals['charged'] += $amount - $running;
          $running = $amount;
          $g['opening'] = $running;
          $g['closing'] = $running;
      } elseif ($kind === 'bf') {
          $g['recordedBf'] = ($g['recordedBf'] ?? 0) + $amount;
      }
      if ($kind === 'opening') {
          // Restated balance: only the difference from the balance before it is new.
          $replaced = $running;
          $delta = $amount - $running;
          $running = $amount;
          $g['charged'] += $delta; $totals['charged'] += $delta;
          $g['closing'] = $running;
      } elseif ($counted) {
          if ($row->transaction_type === 'credit') {
              $running -= $amount;
              if ($kind === 'payment') {
                  $g['paid'] += $amount; $totals['paid'] += $amount;
                  $ref = (string) $row->reference;
                  if ($lastPayment && str_ends_with($ref, '_EXCESS') && $lastPayment['ref'] === substr($ref, 0, -7)) {
                      $lastPayment['amount'] += $amount;
                  } elseif ($amount > 0) {
                      $lastPayment = ['date' => $date, 'amount' => $amount, 'ref' => $ref];
                  }
              } else {
                  $g['credited'] += $amount; $totals['credited'] += $amount;
              }
          } else {
              $running += $amount;
              $g['charged'] += $amount; $totals['charged'] += $amount;
          }
          $g['closing'] = $running;
      }

      // The overpaid part of a payment is stored as its own row (<REF>_EXCESS).
      // Show it as part of the payment it came from: one payment, one line.
      $prevIdx = count($g['rows']) - 1;
      if ($kind === 'payment' && str_ends_with((string) $row->reference, '_EXCESS') && $prevIdx >= 0
          && $g['rows'][$prevIdx]['kind'] === 'payment'
          && (string) $g['rows'][$prevIdx]['model']->reference === substr((string) $row->reference, 0, -7)) {
          $g['rows'][$prevIdx]['amount'] += $amount;
          $g['rows'][$prevIdx]['overpaid'] += $amount;
          $g['rows'][$prevIdx]['running'] = $running;
          $g['rows'][$prevIdx]['stored'] = (float) $row->balance;
          unset($g);
          continue;
      }

      $g['rows'][] = [
          'model' => $row,
          'overpaid' => 0.0,
          'early' => $kind === 'payment' && $date && $termStart && $date->lt($termStart),
          'kind' => $kind,
          'label' => $labelFor($row, $kind),
          'date' => $date,
          'amount' => $amount,
          'isCredit' => $row->transaction_type === 'credit',
          'counted' => $counted,
          'replaced' => $replaced,
          'running' => $running,
          'stored' => (float) $row->balance,
      ];
      unset($g);
  }

  $computedBalance = $running;
  $storedBalance = (float) optional($storedRow)->balance;
  // Stored balances never go below 0: an overpayment is held in <REF>_EXCESS rows instead.
  // Read the unapplied part (_EXCESS less EXCESS_USED_ in the latest term) as credit,
  // the same way the fees service and the API do.
  if ($ledgerRows->isNotEmpty() && $storedBalance <= 0) {
      $lastTermCredits = $ledgerRows->where('term_id', $storedRow->term_id)->where('transaction_type', 'credit');
      $heldExcess = $lastTermCredits->filter(fn ($r) => str_ends_with((string) $r->reference, '_EXCESS'))->sum('amount')
          - $lastTermCredits->filter(fn ($r) => str_starts_with((string) $r->reference, 'EXCESS_USED_'))->sum('amount');
      if ($heldExcess > 0) {
          $storedBalance -= (float) $heldExcess;
      }
  }
  $ledgerMismatch = $ledgerRows->isNotEmpty() && abs($computedBalance - $storedBalance) > 0.5;

  // The hero shows the balance the rest of the system uses (latest stored row).
  $heroBalance = $storedBalance;
  $status = $heroBalance > 0.5 ? 'owing' : ($heroBalance < -0.5 ? 'credit' : 'cleared');
  $statusMeta = [
      'owing' => ['label' => 'Owing', 'icon' => 'bx-error-circle', 'lead' => 'Outstanding balance'],
      'cleared' => ['label' => 'Cleared', 'icon' => 'bx-check-circle', 'lead' => 'Balance'],
      'credit' => ['label' => 'In credit', 'icon' => 'bx-wallet', 'lead' => 'Credit on account'],
  ][$status];

  $lifetimeDue = max($totals['charged'] - $totals['credited'], 0);
  $lifetimeProgress = $lifetimeDue > 0 ? min(100, round($totals['paid'] / $lifetimeDue * 100)) : ($ledgerRows->isEmpty() ? 0 : 100);

  $currentGroup = $currentTerm && isset($groups[$currentTerm->id]) ? $groups[$currentTerm->id] : null;
  if ($currentGroup) {
      // Due this term = what was brought forward (credit counts against it) + new charges − reductions.
      $cgDue = $currentGroup['opening'] + $currentGroup['charged'] - $currentGroup['credited'];
      $cgProgress = $cgDue > 0.5 ? min(100, round($currentGroup['paid'] / $cgDue * 100)) : 100;
  }

  $termName = function ($term) {
      if (!$term) return 'Not linked to a term';
      return trim(($term->type ?? 'Term') . ' ' . ($term->academic_year ?? ''));
  };

  // The period the lifetime figures cover: first entry on record to today.
  $termGroups = array_values(array_filter($groups, fn ($g) => $g['term']));
  $periodFrom = optional($ledgerRows->first(), fn ($r) => $toDate($r->transaction_date));
  $periodFirstTerm = $termGroups ? $termName($termGroups[0]['term']) : null;
  $periodLastTerm = $termGroups ? $termName(end($termGroups)['term']) : null;
  $periodTermCount = count($termGroups);

  // Current term window: its own dates, how far in we are, and the term before it.
  $cw = null;
  $prevTermLabel = null;
  if ($currentTerm) {
      $tz = config('app.timezone');
      $rawStart = $currentTerm->getRawOriginal('start_date');
      $rawEnd = $currentTerm->getRawOriginal('end_date');
      if ($rawStart && $rawEnd) {
          $cwStart = \Carbon\Carbon::parse($rawStart, $tz)->startOfDay();
          $cwEnd = \Carbon\Carbon::parse($rawEnd, $tz)->endOfDay();
          $cwNow = now($tz);
          $cwTotal = max(1, $cwStart->diffInDays($cwEnd) + 1);
          $cwState = $cwNow->lt($cwStart) ? 'upcoming' : ($cwNow->gt($cwEnd) ? 'ended' : 'live');
          $cw = [
              'start' => $cwStart,
              'end' => $cwEnd,
              'state' => $cwState,
              'pct' => $cwState === 'upcoming' ? 0 : ($cwState === 'ended' ? 100 : round(($cwStart->diffInDays($cwNow) + 1) / $cwTotal * 100)),
              'week' => min((int) ceil($cwTotal / 7), (int) floor($cwStart->diffInDays($cwNow) / 7) + 1),
              'weeks' => (int) ceil($cwTotal / 7),
              'left' => (int) $cwNow->diffInDays($cwEnd),
              'toStart' => (int) $cwNow->diffInDays($cwStart),
              'since' => (int) $cwEnd->diffInDays($cwNow),
          ];
      }
      $keys = array_keys($groups);
      $pos = array_search($currentTerm->id, $keys);
      for ($i = ($pos === false ? count($keys) : $pos) - 1; $i >= 0; $i--) {
          if ($groups[$keys[$i]]['term']) { $prevTermLabel = $termName($groups[$keys[$i]]['term']); break; }
      }
  }

  // Newest term first for display; each term reads top-down in date order.
  $displayGroups = array_reverse(array_values($groups));

  if (filled($fTerm)) {
      $displayGroups = array_values(array_filter($displayGroups, fn ($g) => (string) $g['key'] === (string) $fTerm));
  }

  if ($rowFiltersActive) {
      $from = filled($fDateFrom) ? Carbon::parse($fDateFrom)->startOfDay() : null;
      $to = filled($fDateTo) ? Carbon::parse($fDateTo)->endOfDay() : null;
      foreach ($displayGroups as $i => $g) {
          $displayGroups[$i]['rows'] = array_values(array_filter($g['rows'], function ($r) use ($from, $to, $fType) {
              if ($fType && $r['model']->transaction_type !== $fType) return false;
              if ($from && (!$r['date'] || $r['date']->lt($from))) return false;
              if ($to && (!$r['date'] || $r['date']->gt($to))) return false;
              return true;
          }));
      }
      $displayGroups = array_values(array_filter($displayGroups, fn ($g) => count($g['rows']) > 0));
  }

  $visibleCount = array_sum(array_map(fn ($g) => count($g['rows']), $displayGroups));
  $ugx = fn ($v) => number_format(abs((float) $v), 0);
  $signedUgx = fn ($v) => ((float) $v < -0.5 ? '−' : '') . number_format(abs((float) $v), 0);
  $initials = strtoupper(mb_substr((string) $student->first_name, 0, 1) . mb_substr((string) $student->surname, 0, 1));
@endphp

@extends('layouts/contentNavbarLayout')
@section('title', 'SchoolPlus | Student Fees Statement')

@section('vendor-style')
  <style>
    :root {
      --stm-primary: #0f9f6e;
      --stm-primary-strong: #0b7f58;
      --stm-primary-soft: #e7f6f0;

      --stm-owing: #c2410c;
      --stm-owing-strong: #9a3412;
      --stm-owing-soft: #fff1e8;
      --stm-paid: #047857;
      --stm-paid-soft: #e9f7f1;
      --stm-credit: #1d4ed8;
      --stm-credit-soft: #eaf0ff;
      --stm-warn: #a16207;
      --stm-warn-soft: #fdf6e3;
      --stm-warn-border: #ecd9a4;

      --stm-surface: #ffffff;
      --stm-surface-2: #f7f8f7;
      --stm-surface-3: #eff1ef;
      /* Frosted panels: see-through fills for the cards and their bands */
      --stm-glass: rgba(255, 255, 255, .66);
      --stm-glass-2: rgba(247, 248, 247, .55);
      --stm-glass-border: rgba(255, 255, 255, .7);
      --stm-glass-shadow: inset 0 1px 0 rgba(255, 255, 255, .6), 0 10px 30px -12px rgba(16, 24, 20, .18);
      --stm-border: #e3e6e3;
      --stm-border-strong: #cfd4cf;

      --stm-text: #1b2420;
      --stm-text-2: #4a5550;
      --stm-text-muted: #78837d;

      --stm-radius: 10px;
      --stm-radius-lg: 14px;
      --stm-shadow: 0 1px 2px rgba(16, 24, 20, .05), 0 1px 1px rgba(16, 24, 20, .03);
      --stm-ease: cubic-bezier(0.23, 1, 0.32, 1);
    }

    body[data-theme="dark"] {
      --stm-primary: #34c38f;
      --stm-primary-strong: #5fd6a8;
      --stm-primary-soft: rgba(52, 195, 143, .12);

      --stm-owing: #fb923c;
      --stm-owing-strong: #fdba74;
      --stm-owing-soft: rgba(251, 146, 60, .12);
      --stm-paid: #4ade80;
      --stm-paid-soft: rgba(74, 222, 128, .10);
      --stm-credit: #93b4ff;
      --stm-credit-soft: rgba(147, 180, 255, .12);
      --stm-warn: #facc15;
      --stm-warn-soft: rgba(250, 204, 21, .08);
      --stm-warn-border: rgba(250, 204, 21, .28);

      --stm-surface: #1d2321;
      --stm-surface-2: #222a27;
      --stm-surface-3: #29322e;
      --stm-glass: rgba(29, 35, 33, .62);
      --stm-glass-2: rgba(34, 42, 39, .5);
      --stm-glass-border: rgba(255, 255, 255, .08);
      --stm-glass-shadow: inset 0 1px 0 rgba(255, 255, 255, .05), 0 10px 30px -12px rgba(0, 0, 0, .5);
      --stm-border: #303a36;
      --stm-border-strong: #3d4843;

      --stm-text: #e7ece9;
      --stm-text-2: #b6c0bb;
      --stm-text-muted: #8b9690;
      --stm-shadow: 0 1px 2px rgba(0, 0, 0, .3);
    }

    /* Page kit: the statement's own names now point at the shared --tk-* tokens */
    .sp-page, .sp-dialog {
      --stm-primary: var(--tk-primary);
      --stm-primary-strong: var(--tk-primary-strong);
      --stm-primary-soft: var(--tk-primary-soft);
      --stm-paid: var(--tk-ok);
      --stm-paid-soft: var(--tk-ok-soft);
      --stm-warn: var(--tk-warn);
      --stm-warn-soft: var(--tk-warn-soft);
      --stm-surface: var(--tk-raised);
      --stm-surface-2: var(--tk-surface-2);
      --stm-surface-3: var(--tk-surface-2);
      --stm-border: var(--tk-border);
      --stm-border-strong: var(--tk-border-strong);
      --stm-text: var(--tk-ink);
      --stm-text-2: var(--tk-ink-2);
      --stm-text-muted: var(--tk-ink-3);
      --stm-radius-lg: var(--tk-radius);
    }
    body[data-theme="dark"] .sp-page, body[data-theme="dark"] .sp-dialog {
      --stm-glass: rgba(17, 24, 39, .62);
      --stm-glass-2: rgba(30, 41, 59, .45);
      --stm-glass-border: rgba(148, 163, 184, .16);
    }
    .sp-page.stm-page { max-width: none; color: var(--stm-text); }

    .stm { color: var(--stm-text); font-variant-numeric: tabular-nums; }
    .stm .num { font-variant-numeric: tabular-nums; white-space: nowrap; }

    /* Student search (in the header actions) */

    .stm-student-search { position: relative; width: 280px; max-width: 100%; }
    .stm-student-search i.lead { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--stm-text-muted); pointer-events: none; }
    .stm-student-search input {
      width: 100%; height: 38px; padding: 0 12px 0 34px; font-size: .875rem;
      background: var(--stm-surface); color: var(--stm-text);
      border: 1px solid var(--stm-border); border-radius: var(--stm-radius);
      transition: border-color .15s ease, box-shadow .15s ease;
    }
    .stm-student-search input:focus { outline: none; border-color: var(--stm-primary); box-shadow: 0 0 0 3px var(--stm-primary-soft); }
    .stm-search-dropdown {
      position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 1050;
      background: var(--stm-surface); border: 1px solid var(--stm-border); border-radius: var(--stm-radius);
      box-shadow: 0 8px 24px rgba(16, 24, 20, .12); max-height: 320px; overflow-y: auto;
      opacity: 0; transform: translateY(-4px); pointer-events: none;
      transition: opacity .15s var(--stm-ease), transform .15s var(--stm-ease);
    }
    .stm-search-dropdown.show { opacity: 1; transform: none; pointer-events: auto; }
    .stm-search-item { display: block; padding: 10px 14px; color: var(--stm-text); text-decoration: none; border-bottom: 1px solid var(--stm-border); font-size: .875rem; }
    .stm-search-item:last-child { border-bottom: 0; }
    .stm-search-item:hover { background: var(--stm-surface-2); color: var(--stm-text); }

    /* Header meta under the student's name */
    .stm-who-meta { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: .35rem; font-size: .8125rem; color: var(--stm-text-2); }
    .stm-who-meta span { display: inline-flex; align-items: center; gap: 4px; }
    .stm-who-meta i { color: var(--stm-text-muted); }
    .stm-page .sp-title { overflow-wrap: anywhere; }

    .stm-more .dropdown-menu { border: 1px solid var(--stm-border); border-radius: var(--stm-radius); background: var(--stm-surface); box-shadow: 0 8px 24px rgba(16, 24, 20, .12); padding: 6px; min-width: 260px; }
    .stm-menu-note { font-size: .75rem; color: var(--stm-text-muted); padding: 6px 10px 4px; }
    .stm-menu-item {
      display: flex; gap: 10px; align-items: flex-start; width: 100%; text-align: left;
      padding: 8px 10px; border: 0; background: none; border-radius: 8px; color: var(--stm-text); font-size: .875rem;
    }
    .stm-menu-item:hover { background: var(--stm-warn-soft); }
    .stm-menu-item i { font-size: 1.1rem; color: var(--stm-warn); margin-top: 1px; }
    .stm-menu-item small { display: block; color: var(--stm-text-muted); font-size: .75rem; }

    /* Summary band */
    .stm-summary { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 16px; margin-bottom: 20px; }
    .stm-card {
      background: var(--stm-glass); border: 1px solid var(--stm-glass-border); border-radius: var(--stm-radius-lg); box-shadow: var(--stm-glass-shadow);
      -webkit-backdrop-filter: blur(18px) saturate(170%); backdrop-filter: blur(18px) saturate(170%);
    }
    @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) { .stm-card { background: var(--stm-surface); } }
    @media (prefers-reduced-transparency: reduce) { .stm-card { background: var(--stm-surface); -webkit-backdrop-filter: none; backdrop-filter: none; } }
    @media print { .stm-card { background: #fff; -webkit-backdrop-filter: none; backdrop-filter: none; box-shadow: none; border-color: #e3e6e3; } }

    .stm-hero { padding: 20px 22px; position: relative; overflow: hidden; }
    .stm-hero::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 4px; background: var(--stm-tone); }
    .stm-hero.owing { --stm-tone: var(--stm-owing); --stm-tone-soft: var(--stm-owing-soft); }
    .stm-hero.cleared { --stm-tone: var(--stm-paid); --stm-tone-soft: var(--stm-paid-soft); }
    .stm-hero.credit { --stm-tone: var(--stm-credit); --stm-tone-soft: var(--stm-credit-soft); }
    .stm-hero-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .stm-hero-lead { font-size: .8125rem; color: var(--stm-text-2); font-weight: 500; }
    .stm-status { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px 3px 8px; border-radius: 999px; font-size: .75rem; font-weight: 600; background: var(--stm-tone-soft); color: var(--stm-tone); }
    .stm-hero-amount { display: flex; align-items: baseline; gap: 8px; margin: 6px 0 16px; color: var(--stm-text); }
    .stm-hero-amount .cur { font-size: .9375rem; font-weight: 500; color: var(--stm-text-muted); }
    .stm-hero-amount .val { font-size: clamp(2rem, 4vw, 2.6rem); font-weight: 650; letter-spacing: -.02em; line-height: 1.05; }
    .stm-hero.owing .stm-hero-amount .val { color: var(--stm-owing-strong); }
    .stm-hero.credit .stm-hero-amount .val { color: var(--stm-credit); }

    .stm-period { display: flex; gap: 8px; align-items: flex-start; margin: 0 0 12px; padding: 8px 10px; border-radius: 8px;
      background: color-mix(in srgb, var(--stm-text-muted) 8%, transparent); font-size: .8125rem; line-height: 1.45; color: var(--stm-text-muted); }
    .stm-period i { font-size: 1rem; margin-top: 1px; flex-shrink: 0; }
    .stm-period strong { font-weight: 600; color: var(--stm-text); }
    .stm-period-dates { white-space: nowrap; }
    .stm-fig-scope { font-weight: 400; opacity: .8; }
    .stm-fig-scope::before { content: "· "; }
    .stm-figures { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; padding-top: 14px; border-top: 1px solid var(--stm-border); }
    .stm-fig dt { font-size: .75rem; font-weight: 500; color: var(--stm-text-muted); margin-bottom: 2px; }
    .stm-fig dd { margin: 0; font-size: 1rem; font-weight: 600; color: var(--stm-text); }
    .stm-fig dd small { display: block; font-size: .75rem; font-weight: 400; color: var(--stm-text-muted); }

    .stm-progress { margin-top: 14px; }
    .stm-progress-head { display: flex; justify-content: space-between; font-size: .75rem; color: var(--stm-text-2); margin-bottom: 6px; }
    .stm-progress-track { height: 6px; background: var(--stm-surface-3); border-radius: 999px; overflow: hidden; }
    .stm-progress-fill { height: 100%; border-radius: 999px; background: var(--stm-paid); }

    .stm-mismatch {
      display: flex; gap: 8px; align-items: flex-start; margin-top: 14px; padding: 9px 12px;
      background: var(--stm-warn-soft); border: 1px solid var(--stm-warn-border); border-radius: var(--stm-radius);
      font-size: .8125rem; color: var(--stm-text);
    }
    .stm-mismatch i { color: var(--stm-warn); font-size: 1.1rem; margin-top: 1px; }

    .stm-term { padding: 18px 20px; display: flex; flex-direction: column; }
    .stm-term-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; margin-bottom: 12px; }
    .stm-eyebrow { font-size: .75rem; font-weight: 600; color: var(--stm-text-muted); text-transform: uppercase; letter-spacing: .06em; }
    .stm-term-name { font-size: 1rem; font-weight: 600; color: var(--stm-text); }
    .stm-term-lines { margin: 0; display: grid; gap: 0; }
    .stm-term-line { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; font-size: .875rem; border-bottom: 1px dashed var(--stm-border); }
    .stm-term-line dt { font-weight: 400; color: var(--stm-text-2); }
    .stm-term-line dd { margin: 0; font-weight: 500; color: var(--stm-text); }
    .stm-term-line.total { border-bottom: 0; padding-top: 10px; }
    .stm-term-line.total dt { color: var(--stm-text); font-weight: 600; }
    .stm-term-line.total dd { font-weight: 700; font-size: 1rem; }
    .stm-term-line .pay { color: var(--stm-paid); }
    .stm-term-pct { font-size: .8125rem; color: var(--stm-text-2); white-space: nowrap; }
    .stm-term-pct strong { font-size: 1rem; font-weight: 700; color: var(--stm-text); }
    .stm-term-line dt small { display: block; font-size: .75rem; color: var(--stm-text-muted); margin-top: 1px; }
    .stm-window { margin: -2px 0 14px; }
    .stm-window-dates { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; font-size: .75rem; color: var(--stm-text-muted); margin-bottom: 6px; }
    .stm-window-state { font-weight: 600; color: var(--stm-primary-strong); text-align: center; }
    .stm-window.ended .stm-window-state { color: var(--stm-owing); }
    .stm-window.upcoming .stm-window-state { color: var(--stm-credit); }
    .stm-window-track { position: relative; height: 4px; border-radius: 999px; background: repeating-linear-gradient(90deg, var(--stm-border-strong) 0 6px, transparent 6px 9px); }
    .stm-window-fill { height: 100%; border-radius: 999px; background: var(--stm-primary); }
    .stm-window-today { position: absolute; top: 50%; width: 10px; height: 10px; border-radius: 50%; background: var(--stm-surface); border: 2px solid var(--stm-primary); transform: translate(-50%, -50%); }
    .stm-term-empty { color: var(--stm-text-muted); font-size: .875rem; margin: auto 0; }

    /* Toolbar */
    .stm-ledger-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; flex-wrap: wrap; margin-bottom: 10px; }
    .stm-ledger-head h2 { font-size: 1rem; font-weight: 600; margin: 0; color: var(--stm-text); }
    .stm-ledger-head p { margin: 2px 0 0; font-size: .8125rem; color: var(--stm-text-muted); }
    .stm-filters { display: flex; gap: 8px; flex-wrap: wrap; align-items: flex-end; padding: 12px; margin-bottom: 14px; background: var(--stm-glass-2); border: 1px solid var(--stm-glass-border); border-radius: var(--stm-radius-lg); }
    .stm-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .stm-field label { font-size: .75rem; font-weight: 500; color: var(--stm-text-2); }
    .stm-input {
      height: 36px; padding: 0 10px; font-size: .875rem; color: var(--stm-text);
      background: var(--stm-surface); border: 1px solid var(--stm-border); border-radius: 8px;
    }
    .stm-input:focus { outline: none; border-color: var(--stm-primary); box-shadow: 0 0 0 3px var(--stm-primary-soft); }
    body[data-theme="dark"] .stm-input { color-scheme: dark; }
    .stm-field.term { flex: 1 1 200px; }
    .stm-field.date { flex: 0 1 150px; }
    .stm-field.type { flex: 0 1 150px; }
    .stm-filters .stm-filter-actions { display: flex; gap: 6px; margin-left: auto; }
    .stm-filters .stm-filter-actions .sp-button { height: 36px; }

    .stm-filter-note { display: flex; gap: 8px; align-items: center; font-size: .8125rem; color: var(--stm-text-2); margin: -4px 0 12px; }
    .stm-filter-note i { color: var(--stm-credit); }

    /* Term groups */
    .stm-group { margin-bottom: 12px; overflow: hidden; }
    .stm-group > summary {
      list-style: none; cursor: pointer; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
      padding: 14px 18px; background: transparent;
    }
    .stm-group > summary::-webkit-details-marker { display: none; }
    .stm-group > summary:hover { background: var(--stm-glass-2); }
    .stm-group > summary:focus-visible { outline: 2px solid var(--stm-primary); outline-offset: -2px; }
    .stm-chevron { font-size: 1.25rem; color: var(--stm-text-muted); transition: transform .2s var(--stm-ease); }
    .stm-group[open] .stm-chevron { transform: rotate(90deg); }
    .stm-group-title { display: flex; flex-direction: column; min-width: 0; margin-right: auto; }
    .stm-group-title strong { font-size: .9375rem; font-weight: 600; color: var(--stm-text); display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .stm-group-title span { font-size: .75rem; color: var(--stm-text-muted); }
    .stm-pill { font-size: .6875rem; font-weight: 600; padding: 2px 8px; border-radius: 999px; background: var(--stm-primary-soft); color: var(--stm-primary-strong); }
    .stm-group-stats { display: flex; gap: 20px; font-size: .8125rem; }
    .stm-group-stats div { display: flex; flex-direction: column; align-items: flex-end; }
    .stm-group-stats dt { font-weight: 400; font-size: .6875rem; color: var(--stm-text-muted); text-transform: uppercase; letter-spacing: .05em; }
    .stm-group-stats dd { margin: 0; font-weight: 600; color: var(--stm-text); }
    .stm-group-stats .pay { color: var(--stm-paid); }

    /* Ledger table */
    .stm-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .stm-table th {
      text-align: left; font-size: .6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em;
      color: var(--stm-text-muted); padding: 8px 18px; background: var(--stm-glass-2);
      border-top: 1px solid var(--stm-border); border-bottom: 1px solid var(--stm-border);
    }
    .stm-table th.r, .stm-table td.r { text-align: right; }
    .stm-table td { padding: 11px 18px; border-bottom: 1px solid var(--stm-border); vertical-align: top; color: var(--stm-text); }
    .stm-table tbody tr:last-child td { border-bottom: 0; }
    .stm-table td.date { white-space: nowrap; color: var(--stm-text-2); width: 120px; }
    .stm-table td.amt { width: 130px; }
    .stm-table td.bal { width: 140px; font-weight: 650; }
    .stm-desc-main { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-weight: 500; }
    .stm-desc-sub { font-size: .75rem; color: var(--stm-text-muted); margin-top: 2px; overflow-wrap: anywhere; }
    .stm-code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .6875rem; color: var(--stm-text-muted); }
    .stm-receipt { display: inline-flex; align-items: center; gap: .25rem; margin-top: .2rem; font-size: .75rem; font-weight: 600; color: var(--brand-text); text-decoration: none; }
    .stm-receipt:hover { text-decoration: underline; }
    @media print { .stm-receipt { display: none; } }

    .stm-tag { display: inline-flex; align-items: center; gap: 3px; font-size: .6875rem; font-weight: 600; padding: 1px 7px; border-radius: 6px; background: var(--stm-surface-3); color: var(--stm-text-2); }
    .stm-tag.pay { background: var(--stm-paid-soft); color: var(--stm-paid); }
    .stm-tag.adj { background: var(--stm-warn-soft); color: var(--stm-warn); }
    .stm-tag.cr { background: var(--stm-credit-soft); color: var(--stm-credit); }
    .stm-tag.aid { background: var(--stm-paid-soft); color: var(--stm-paid); }

    .stm-table tr.is-payment td { background: color-mix(in srgb, var(--stm-paid-soft) 60%, transparent); }
    .stm-table tr.is-payment td:first-child { box-shadow: inset 3px 0 0 var(--stm-paid); }
    .stm-charge { color: var(--stm-text); }
    .stm-payment { color: var(--stm-paid); font-weight: 600; }
    .stm-muted-amt { color: var(--stm-text-muted); }
    .stm-empty-cell { color: var(--stm-border-strong); }
    .bal-owing { color: var(--stm-text); }
    .bal-credit { color: var(--stm-credit); }

    .stm-table tr.is-bf td { background: var(--stm-glass-2); color: var(--stm-text-2); font-style: normal; }
    .stm-table tr.is-bf .stm-desc-main { font-weight: 500; color: var(--stm-text-2); }
    .stm-table tr.is-info td { color: var(--stm-text-muted); }
    .stm-table tr.is-info .stm-desc-main { font-weight: 400; color: var(--stm-text-2); }

    .stm-admin-note { display: inline-flex; align-items: center; gap: 4px; font-size: .6875rem; color: var(--stm-warn); background: var(--stm-warn-soft); border: 1px solid var(--stm-warn-border); padding: 1px 7px; border-radius: 6px; }

    .stm-group-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 10px 18px; border-top: 1px solid var(--stm-border); background: var(--stm-glass-2); font-size: .8125rem; color: var(--stm-text-2); }
    .stm-group-foot strong { color: var(--stm-text); }

    .stm-empty { text-align: center; padding: 48px 20px; color: var(--stm-text-2); }
    .stm-empty i { font-size: 2rem; color: var(--stm-text-muted); display: block; margin-bottom: 8px; }
    .stm-empty h3 { font-size: 1rem; font-weight: 600; color: var(--stm-text); margin-bottom: 4px; }

    .stm-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: .75rem; color: var(--stm-text-muted); margin-top: 8px; }

    /* Export dialog form */
    .stm-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .stm-form-group { display: flex; flex-direction: column; gap: 4px; margin-bottom: 14px; }
    .stm-form-label { font-size: .8125rem; font-weight: 500; color: var(--stm-text-2); }
    .stm-form-control { height: 38px; padding: 0 10px; font-size: .875rem; color: var(--stm-text); background: var(--stm-surface); border: 1px solid var(--stm-border); border-radius: 8px; }
    .stm-form-control:focus { outline: none; border-color: var(--stm-primary); box-shadow: 0 0 0 3px var(--stm-primary-soft); }
    body[data-theme="dark"] .stm-form-control { color-scheme: dark; }

    @media (max-width: 991.98px) {
      .stm-summary { grid-template-columns: 1fr; }
    }

    @media (max-width: 767.98px) {
      .stm-student-search { width: 100%; }
      .stm-page .sp-head-actions > .sp-button { width: auto; flex: 1 1 auto; }
      .stm-page .sp-head-actions .stm-more { flex: 0 0 auto; width: auto; }
      .stm-page .sp-head-actions .stm-more .sp-button { width: auto; }
      .stm-hero { padding: 18px; }
      .stm-figures { grid-template-columns: 1fr 1fr; }
      .stm-field.term, .stm-field.date, .stm-field.type { flex: 1 1 calc(50% - 8px); }
      .stm-filters .stm-filter-actions { width: 100%; margin-left: 0; }
      .stm-filters .stm-filter-actions .sp-button { flex: 1; }
      .stm-form-row { grid-template-columns: 1fr; gap: 0; }

      .stm-group > summary { padding: 12px 14px; gap: 10px; }
      .stm-group-stats { width: 100%; justify-content: space-between; gap: 8px; padding-left: 34px; }
      .stm-group-stats div { align-items: flex-start; }

      /* Ledger rows become cards */
      .stm-table thead { display: none; }
      .stm-table, .stm-table tbody, .stm-table tr, .stm-table td { display: block; width: auto; }
      .stm-table tr {
        display: grid; grid-template-columns: 1fr auto; gap: 2px 12px;
        padding: 12px 14px; border-bottom: 1px solid var(--stm-border);
      }
      .stm-table tbody tr:last-child { border-bottom: 0; }
      .stm-table td { padding: 0; border: 0; background: none !important; box-shadow: none !important; }
      .stm-table tr.is-payment { background: color-mix(in srgb, var(--stm-paid-soft) 60%, transparent); box-shadow: inset 3px 0 0 var(--stm-paid); }
      .stm-table tr.is-bf { background: var(--stm-surface-2); }
      .stm-table td.desc { grid-column: 1; grid-row: 1; }
      .stm-table td.date { grid-column: 1; grid-row: 2; width: auto; font-size: .75rem; color: var(--stm-text-muted); }
      .stm-table td.amt { grid-column: 2; grid-row: 1; width: auto; text-align: right; }
      .stm-table td.amt.is-blank { display: none; }
      .stm-table td.bal { grid-column: 2; grid-row: 2; width: auto; text-align: right; font-size: .75rem; font-weight: 500; color: var(--stm-text-muted); }
      .stm-table td.bal::before { content: "Bal "; }
      .stm-table td.bal.is-blank::before { content: ""; }
      .stm-group-foot { padding: 10px 14px; }
    }

    @media (prefers-reduced-motion: reduce) {
      .stm *, .stm *::before { transition: none !important; }
    }
  </style>
@endsection

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y stm">
  <div class="sp-page stm-page">

    <x-sp.page-header eyebrow="Fees statement" :title="$student->getFullNameAttribute()">
      <div class="stm-who-meta">
      <span><i class="bx bx-id-card" aria-hidden="true"></i>{{ $student->student_code }}</span>
      @if($student->class)
        <span><i class="bx bx-group" aria-hidden="true"></i>{{ trim(($student->class->level_name ?? '') . ' ' . ($student->class->name ?? '')) }}</span>
      @endif
      @if($student->gender)
        <span><i class="bx bx-user" aria-hidden="true"></i>{{ $student->gender }}</span>
      @endif
      </div>
      <x-slot:actions>
        <div class="stm-student-search">
          <i class="bx bx-search lead" aria-hidden="true"></i>
          <input type="search" id="student-search" placeholder="Find another student…" autocomplete="off"
                 aria-label="Find another student">
          <div id="search-results" class="stm-search-dropdown" role="listbox"></div>
        </div>
          <a href="{{ route('fees.index') }}" class="sp-button sp-quiet">
            <i class="bx bx-arrow-back" aria-hidden="true"></i> Fees
          </a>
          <a href="{{ route('students.statements.print', ['student' => $student->id]) }}" class="sp-button sp-quiet">
            <i class="bx bx-printer" aria-hidden="true"></i> Print
          </a>
          <button type="button" class="sp-button sp-go" data-bs-toggle="modal" data-bs-target="#generateReportModal">
            <i class="bx bx-download" aria-hidden="true"></i> Export report
          </button>
          @if($isAdmin)
            <div class="dropdown stm-more">
              <button type="button" class="sp-button sp-quiet" data-bs-toggle="dropdown" aria-expanded="false"
                      aria-label="More actions">
                <i class="bx bx-dots-horizontal-rounded" aria-hidden="true"></i><span class="d-none d-sm-inline">More</span>
              </button>
              <div class="dropdown-menu dropdown-menu-end">
                <div class="stm-menu-note">These change this student's records.</div>
                <form action="{{ route('students.statements.repair', ['student' => $student->id]) }}" method="POST">
                  @csrf
                  <button type="submit" class="stm-menu-item">
                    <i class="bx bx-wrench" aria-hidden="true"></i>
                    <span>Repair statement<small>Remove duplicates and recalculate balances</small></span>
                  </button>
                </form>
                <form action="{{ route('fees.structure-sync.sync-student', ['student' => $student->id]) }}" method="POST">
                  @csrf
                  <button type="submit" class="stm-menu-item">
                    <i class="bx bx-sync" aria-hidden="true"></i>
                    <span>Sync with fees structure<small>Match fees to the current structure</small></span>
                  </button>
                </form>
              </div>
            </div>
          @endif
      </x-slot:actions>
    </x-sp.page-header>

    {{-- Summary --}}
    <div class="stm-summary">
      <section class="stm-card stm-hero {{ $status }}" aria-labelledby="stm-hero-lead">
        <div class="stm-hero-top">
          <span class="stm-hero-lead" id="stm-hero-lead">{{ $statusMeta['lead'] }}</span>
          <span class="stm-status"><i class="bx {{ $statusMeta['icon'] }}" aria-hidden="true"></i>{{ $statusMeta['label'] }}</span>
        </div>
        <div class="stm-hero-amount">
          <span class="cur">UGX</span>
          <span class="val num">{{ $ugx($heroBalance) }}</span>
        </div>

        @if($ledgerRows->isNotEmpty())
          <p class="stm-period">
            <i class="bx bx-calendar" aria-hidden="true"></i>
            <span>
              <strong>All terms on record</strong>,
              @if($periodFirstTerm && $periodFirstTerm !== $periodLastTerm)
                {{ $periodFirstTerm }} to {{ $periodLastTerm }}
                ({{ $periodTermCount }} {{ \Illuminate\Support\Str::plural('term', $periodTermCount) }})
              @elseif($periodFirstTerm)
                {{ $periodFirstTerm }} only
              @endif
              @if($periodFrom)
                <span class="stm-period-dates">· first entry {{ $periodFrom->format('d M Y') }}, up to today</span>
              @endif
            </span>
          </p>
        @endif

        <dl class="stm-figures">
          <div class="stm-fig">
            <dt>Total billed <span class="stm-fig-scope">all terms</span></dt>
            <dd class="num">{{ $ugx($totals['charged']) }}
              @if($totals['credited'] > 0)
                <small>less {{ $ugx($totals['credited']) }} in reductions</small>
              @endif
            </dd>
          </div>
          <div class="stm-fig">
            <dt>Total paid <span class="stm-fig-scope">all terms</span></dt>
            <dd class="num">{{ $ugx($totals['paid']) }}</dd>
          </div>
          <div class="stm-fig">
            <dt>Last payment</dt>
            <dd>
              @if($lastPayment)
                <span class="num">{{ $ugx($lastPayment['amount']) }}</span>
                <small>{{ optional($lastPayment['date'])->format('d M Y') }}</small>
              @else
                <span style="color: var(--stm-text-muted); font-weight: 500;">None yet</span>
              @endif
            </dd>
          </div>
        </dl>

        <div class="stm-progress">
          <div class="stm-progress-head">
            <span>Paid of everything billed across all terms</span>
            <span class="num">{{ $lifetimeProgress }}%</span>
          </div>
          <div class="stm-progress-track" role="progressbar" aria-label="Share of fees paid"
               aria-valuenow="{{ $lifetimeProgress }}" aria-valuemin="0" aria-valuemax="100">
            <div class="stm-progress-fill" style="width: {{ $lifetimeProgress }}%"></div>
          </div>
        </div>

        @if($isAdmin && $ledgerMismatch)
          <div class="stm-mismatch" role="note">
            <i class="bx bx-error" aria-hidden="true"></i>
            <div>
              <strong>Ledger mismatch.</strong>
              Adding up the entries below gives UGX {{ $signedUgx($computedBalance) }},
              but the stored balance (with any overpayment held on account) is UGX {{ $signedUgx($storedBalance) }}.
              The running balance below is the added-up figure.
            </div>
          </div>
        @endif
      </section>

      <section class="stm-card stm-term" aria-labelledby="stm-term-name">
        <div class="stm-term-head">
          <div>
            <div class="stm-eyebrow">Current term</div>
            <div class="stm-term-name" id="stm-term-name">{{ $currentTerm ? $termName($currentTerm) : 'No current term set' }}</div>
          </div>
          @if($currentTerm && $currentGroup)
            <span class="stm-term-pct num" title="Paid this term, out of everything due this term including the amount brought forward">
              <strong>{{ $cgProgress }}%</strong> paid
            </span>
          @endif
        </div>

        @if($cw)
          <div class="stm-window {{ $cw['state'] }}" aria-label="Term runs {{ $cw['start']->format('j M Y') }} to {{ $cw['end']->format('j M Y') }}">
            <div class="stm-window-dates num">
              <span>{{ $cw['start']->format('j M') }}</span>
              <span class="stm-window-state">
                @if($cw['state'] === 'live')
                  Week {{ $cw['week'] }} of {{ $cw['weeks'] }} · {{ $cw['left'] }} {{ Str::plural('day', $cw['left']) }} left
                @elseif($cw['state'] === 'upcoming')
                  Starts in {{ $cw['toStart'] }} {{ Str::plural('day', $cw['toStart']) }}
                @else
                  Ended {{ $cw['since'] }} {{ Str::plural('day', $cw['since']) }} ago
                @endif
              </span>
              <span>{{ $cw['end']->format('j M Y') }}</span>
            </div>
            <div class="stm-window-track" aria-hidden="true">
              <div class="stm-window-fill" style="width: {{ $cw['pct'] }}%"></div>
              @if($cw['state'] === 'live')<span class="stm-window-today" style="left: {{ $cw['pct'] }}%"></span>@endif
            </div>
          </div>
        @endif

        @if($currentGroup)
          <dl class="stm-term-lines">
            <div class="stm-term-line">
              <dt>Brought forward<small>{{ $currentGroup['restated'] ? 'confirmed by the school at re-onboarding' : ($prevTermLabel ? 'from '.$prevTermLabel : 'from before this term') }}</small></dt>
              <dd class="num">{{ $signedUgx($currentGroup['opening']) }}</dd>
            </div>
            <div class="stm-term-line">
              <dt>Charged this term<small>fees billed for {{ $termName($currentTerm) }}</small></dt>
              <dd class="num">+{{ $ugx($currentGroup['charged']) }}</dd>
            </div>
            @if($currentGroup['credited'] > 0)
              <div class="stm-term-line">
                <dt>Reductions and credits</dt>
                <dd class="num">−{{ $ugx($currentGroup['credited']) }}</dd>
              </div>
            @endif
            <div class="stm-term-line">
              <dt>Paid this term<small>{{ $cw ? 'since '.$cw['start']->format('j M') : 'payments posted to this term' }}</small></dt>
              <dd class="num pay">{{ $currentGroup['paid'] > 0 ? '−' : '' }}{{ $ugx($currentGroup['paid']) }}</dd>
            </div>
            <div class="stm-term-line total">
              <dt>{{ $currentGroup['closing'] < -0.5 ? 'In credit' : 'Due now' }}<small>{{ $currentGroup['closing'] < -0.5 ? 'carries into the next term' : 'brought forward + this term, less payments' }}</small></dt>
              <dd class="num">{{ $ugx($currentGroup['closing']) }}</dd>
            </div>
          </dl>
          <div class="stm-progress" style="margin-top:auto; padding-top: 10px;">
            <div class="stm-progress-track" role="progressbar" aria-label="Share of this term's amount paid"
                 aria-valuenow="{{ $cgProgress }}" aria-valuemin="0" aria-valuemax="100">
              <div class="stm-progress-fill" style="width: {{ $cgProgress }}%"></div>
            </div>
          </div>
        @else
          <p class="stm-term-empty">
            {{ $currentTerm ? 'Nothing has been billed or paid for this term yet.' : 'Set a current term to see this term’s breakdown.' }}
          </p>
        @endif
      </section>
    </div>

    {{-- Ledger --}}
    <div class="stm-ledger-head">
      <div>
        <h2>Transactions</h2>
        <p>
          {{ $visibleCount }} {{ Str::plural('entry', $visibleCount) }}
          @if(!$anyFilterActive) across {{ count($displayGroups) }} {{ Str::plural('term', count($displayGroups)) }}, newest term first @endif
        </p>
      </div>
    </div>

    <form method="GET" class="stm-filters" id="filtersPanel" role="search" aria-label="Filter transactions">
      <div class="stm-field term">
        <label for="f-term">Term</label>
        <select id="f-term" name="term" class="stm-input" onchange="this.form.submit()">
          <option value="">All terms</option>
          @foreach($terms->sortByDesc('start_date') as $t)
            <option value="{{ $t->id }}" {{ (string) $fTerm === (string) $t->id ? 'selected' : '' }}>
              {{ $termName($t) }}{{ $currentTerm && $currentTerm->id === $t->id ? ' (current)' : '' }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="stm-field date">
        <label for="f-from">From</label>
        <input id="f-from" type="date" name="date_from" class="stm-input" value="{{ $fDateFrom }}">
      </div>
      <div class="stm-field date">
        <label for="f-to">To</label>
        <input id="f-to" type="date" name="date_to" class="stm-input" value="{{ $fDateTo }}">
      </div>
      <div class="stm-field type">
        <label for="f-type">Type</label>
        <select id="f-type" name="transaction_type" class="stm-input">
          <option value="">All types</option>
          <option value="debit" {{ $fType === 'debit' ? 'selected' : '' }}>Charges only</option>
          <option value="credit" {{ $fType === 'credit' ? 'selected' : '' }}>Payments only</option>
        </select>
      </div>
      <div class="stm-filter-actions">
        @if($anyFilterActive)
          <a href="{{ url()->current() }}" class="sp-button sp-quiet sp-sm">Clear</a>
        @endif
        <button type="submit" class="sp-button sp-quiet sp-sm">
          <i class="bx bx-filter-alt" aria-hidden="true"></i> Apply
        </button>
      </div>
    </form>

    @if($rowFiltersActive)
      <div class="stm-filter-note">
        <i class="bx bx-info-circle" aria-hidden="true"></i>
        Filtered view. The balance column shows each entry's recorded balance.
      </div>
    @endif

    @forelse($displayGroups as $gi => $g)
      @php
        $isCurrent = $currentTerm && (string) $g['key'] === (string) $currentTerm->id;
        $openGroup = $anyFilterActive || $gi < 2 || $isCurrent;
        $showBf = !$rowFiltersActive && ($g['opening'] != 0.0 || $g['recordedBf'] !== null);
        $bfDiffers = $g['recordedBf'] !== null && abs($g['recordedBf'] - $g['opening']) > 0.5;
      @endphp
      <details class="stm-card stm-group" {{ $openGroup ? 'open' : '' }}>
        <summary>
          <i class="bx bx-chevron-right stm-chevron" aria-hidden="true"></i>
          <div class="stm-group-title">
            <strong>
              {{ $termName($g['term']) }}
              @if($isCurrent)<span class="stm-pill">Current</span>@endif
            </strong>
            <span>
              @if($g['term'] && $g['term']->start_date)
                {{ $toDate($g['term']->start_date)?->format('d M Y') }} – {{ $toDate($g['term']->end_date)?->format('d M Y') ?? '…' }}
              @else
                {{ optional($g['from'])->format('d M Y') }} – {{ optional($g['to'])->format('d M Y') }}
              @endif
            </span>
          </div>
          <dl class="stm-group-stats">
            <div><dt>Charged</dt><dd class="num">{{ $ugx($g['charged']) }}</dd></div>
            <div><dt>Paid</dt><dd class="num pay">{{ $ugx($g['paid']) }}</dd></div>
            @unless($rowFiltersActive)
              <div><dt>{{ $g['closing'] < -0.5 ? 'Credit' : 'Balance' }}</dt><dd class="num">{{ $ugx($g['closing']) }}</dd></div>
            @endunless
          </dl>
        </summary>

        <table class="stm-table">
          <thead>
            <tr>
              <th scope="col">Date</th>
              <th scope="col">Description</th>
              <th scope="col" class="r">Charge</th>
              <th scope="col" class="r">Payment</th>
              <th scope="col" class="r">Balance</th>
            </tr>
          </thead>
          <tbody>
            @if($showBf)
              <tr class="is-bf">
                <td class="date">{{ ($termStartFor($g['term']?->id) ?? $g['from'])?->format('d M Y') }}</td>
                <td class="desc">
                  <div class="stm-desc-main">Balance brought forward</div>
                  <div class="stm-desc-sub">
                    @if($g['restated'])
                      Confirmed by the school at re-onboarding
                      @if(abs(($g['replacedBalance'] ?? 0) - $g['opening']) > 0.5)
                        (the system had {{ $signedUgx($g['replacedBalance'] ?? 0) }} from earlier terms)
                      @endif
                    @else
                    {{ $g['opening'] < -0.5 ? 'Credit from earlier terms' : 'Unpaid from earlier terms' }}
                    @endif
                    @if($isAdmin && $bfDiffers)
                      <span class="stm-admin-note" title="The carry-forward row stored for this term">
                        <i class="bx bx-error" aria-hidden="true"></i> Stored carry-forward says {{ $ugx($g['recordedBf']) }}
                      </span>
                    @endif
                  </div>
                </td>
                <td class="amt r is-blank"><span class="stm-empty-cell" aria-hidden="true">—</span></td>
                <td class="amt r is-blank"><span class="stm-empty-cell" aria-hidden="true">—</span></td>
                <td class="bal r num {{ $g['opening'] < -0.5 ? 'bal-credit' : '' }}">{{ $signedUgx($g['opening']) }}</td>
              </tr>
            @endif

            @foreach($g['rows'] as $r)
              {{-- Carry-forward and "earlier overpayment applied" rows repeat what the brought-forward line already shows. --}}
              @continue(!$rowFiltersActive && in_array($r['kind'], ['bf', 'applied'], true))
              @php
                $m = $r['model'];
                $rowClass = match (true) {
                    $r['kind'] === 'payment' => 'is-payment',
                    $r['kind'] === 'bf' => 'is-bf',
                    !$r['counted'] => 'is-info',
                    default => '',
                };
                $balance = $rowFiltersActive ? $r['stored'] : $r['running'];
                $desc = trim((string) $m->description);
                $narr = trim((string) $m->narration);
                $sub = collect([$desc !== '' && strcasecmp($desc, $r['label']) !== 0 ? $desc : null,
                                $narr !== '' && !str_starts_with($narr, 'System generated') && $narr !== $desc ? $narr : null])
                       ->filter()->implode(' · ');
                $tag = match ($r['kind']) {
                    'payment' => ['Payment', 'pay', 'bx-check'],
                    'adjustment' => ['Adjustment', 'adj', 'bx-transfer-alt'],
                    'credit' => ['Credit', 'cr', 'bx-plus'],
                    'applied' => ['Not counted', '', 'bx-info-circle'],
                    'bf' => ['Carry-forward', '', 'bx-right-arrow-alt'],
                    'opening' => ['Opening balance', '', 'bx-flag'],
                    default => null,
                };
                if ($r['early']) {
                    $tag = ['Paid early', 'pay', 'bx-time-five'];
                }
                if (str_starts_with((string) $m->reference, 'AID-')) {
                    $tag = ['Financial aid', 'aid', 'bx-award'];
                }
                $notes = [];
                if ($r['early']) {
                    $notes[] = 'Paid on ' . $r['date']->format('j M Y') . ', before the term started';
                }
                if ($r['overpaid'] > 0.5) {
                    $notes[] = 'UGX ' . $ugx($r['overpaid']) . ' of this was more than was owed, so it is kept as credit';
                }
                if ($notes) {
                    $sub = implode(' · ', array_filter([implode('. ', $notes), $sub !== '' ? $sub : null]));
                }
                if ($r['kind'] === 'opening' && abs((float) $r['replaced']) > 0.5) {
                    $sub = trim('Includes the earlier balance of ' . $signedUgx($r['replaced']) . ', so it replaces it rather than adding to it' . ($sub !== '' ? ' · ' . $sub : ''));
                }
              @endphp
              <tr class="{{ $rowClass }}">
                <td class="date">{{ optional($r['date'])->format('d M Y') ?? '—' }}</td>
                <td class="desc">
                  <div class="stm-desc-main">
                    {{ $r['label'] }}
                    @if($tag)
                      <span class="stm-tag {{ $tag[1] }}"><i class="bx {{ $tag[2] }}" aria-hidden="true"></i>{{ $tag[0] }}</span>
                    @endif
                  </div>
                  @if($sub !== '')
                    <div class="stm-desc-sub">{{ $sub }}</div>
                  @endif
                  @if($m->reference)
                    <div class="stm-code">{{ $m->reference }}</div>
                  @endif
                  @if($canPrintReceipts && $r['kind'] === 'payment' && $r['isCredit'])
                    @php $rc = $receiptFor[$m->id] ?? null; @endphp
                    <a class="stm-receipt" href="{{ $rc ? route('receipts.show', $rc->id) : route('receipts.for-statement', $m->id) }}">
                      <i class="bx bx-receipt" aria-hidden="true"></i>{{ $rc ? 'Receipt ' . $rc->number . ($rc->status === 'cancelled' ? ' (cancelled)' : '') : 'Print receipt' }}
                    </a>
                  @endif
                </td>
                @if(!$r['isCredit'])
                  <td class="amt r num {{ $r['counted'] ? 'stm-charge' : 'stm-muted-amt' }}">+{{ $ugx($r['amount']) }}</td>
                  <td class="amt r is-blank"><span class="stm-empty-cell" aria-hidden="true">—</span></td>
                @else
                  <td class="amt r is-blank"><span class="stm-empty-cell" aria-hidden="true">—</span></td>
                  <td class="amt r num {{ $r['kind'] === 'payment' ? 'stm-payment' : ($r['counted'] ? '' : 'stm-muted-amt') }}">−{{ $ugx($r['amount']) }}</td>
                @endif
                @if($r['counted'] || $rowFiltersActive)
                  <td class="bal r num {{ $balance < -0.5 ? 'bal-credit' : 'bal-owing' }}">{{ $signedUgx($balance) }}</td>
                @else
                  <td class="bal r is-blank"><span class="stm-empty-cell" aria-hidden="true">—</span></td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>

        @unless($rowFiltersActive)
          <div class="stm-group-foot">
            <span>{{ $g['closing'] < -0.5 ? 'In credit at end of term' : 'Balance at end of term' }}</span>
            <strong class="num">UGX {{ $ugx($g['closing']) }}</strong>
          </div>
        @endunless
      </details>
    @empty
      <div class="stm-card stm-empty">
        <i class="bx bx-receipt" aria-hidden="true"></i>
        @if($anyFilterActive)
          <h3>No transactions match these filters</h3>
          <p class="mb-3">Try a wider date range or another term.</p>
          <a href="{{ url()->current() }}" class="sp-button sp-quiet">Clear filters</a>
        @else
          <h3>No transactions yet</h3>
          <p class="mb-0">Fees and payments for this student will appear here.</p>
        @endif
      </div>
    @endforelse

    @if($visibleCount > 0)
      <div class="stm-legend">
        <span>+ adds to what is owed</span>
        <span>− reduces it</span>
        <span>Negative balance = money in credit</span>
      </div>
    @endif
  </div>
  </div>

  {{-- Generate report modal --}}
  <div class="modal fade sp-dialog" id="generateReportModal" tabindex="-1" aria-labelledby="generateReportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="generateReportTitle"><i class="bx bx-download me-2" aria-hidden="true"></i> Export report</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="reportForm" method="POST"
              action="{{ route('students.statements.report', ['student' => $student->id]) }}">
          @csrf
          <div class="modal-body">
            <div class="stm-form-row">
              <div class="stm-form-group">
                <label class="stm-form-label" for="r-type">Report type</label>
                <select id="r-type" name="report_type" class="stm-form-control" required>
                  <option value="statement">Full statement</option>
                  <option value="summary">Summary only</option>
                  <option value="detailed">Detailed analysis</option>
                </select>
              </div>
              <div class="stm-form-group">
                <label class="stm-form-label" for="r-format">Format</label>
                <select id="r-format" name="format" class="stm-form-control" required>
                  <option value="pdf">PDF</option>
                  <option value="csv">CSV</option>
                  <option value="xlsx">Excel</option>
                </select>
              </div>
            </div>
            <div class="stm-form-row">
              <div class="stm-form-group">
                <label class="stm-form-label" for="r-from">From</label>
                <input id="r-from" type="date" name="report_date_from" class="stm-form-control"
                       value="{{ $currentTermStart ?? '' }}">
              </div>
              <div class="stm-form-group">
                <label class="stm-form-label" for="r-to">To</label>
                <input id="r-to" type="date" name="report_date_to" class="stm-form-control"
                       value="{{ $currentTermEnd ?? date('Y-m-d') }}">
              </div>
            </div>
            <label style="display: flex; align-items: center; gap: 8px; font-size: .875rem; cursor: pointer; color: var(--stm-text);">
              <input type="checkbox" name="include_transactions" value="1" checked style="accent-color: var(--stm-primary);">
              Include every transaction
            </label>
          </div>
          <div class="modal-footer">
            <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="sp-button sp-go" id="reportSubmit">
              <i class="bx bx-download" aria-hidden="true"></i> Download
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    (function () {
      'use strict';

      document.addEventListener('DOMContentLoaded', function () {
        initStudentSearch();
        initReportForm();
      });

      function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (c) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
      }

      function initStudentSearch() {
        const searchInput = document.getElementById('student-search');
        const searchResults = document.getElementById('search-results');
        if (!searchInput || !searchResults) return;

        let timeout;
        searchInput.addEventListener('input', function () {
          clearTimeout(timeout);
          const query = this.value.trim();
          if (query.length < 2) {
            searchResults.classList.remove('show');
            return;
          }
          timeout = setTimeout(() => {
            fetch(`/api/students/search?q=${encodeURIComponent(query)}`)
              .then(res => res.json())
              .then(data => {
                if (!Array.isArray(data) || data.length === 0) {
                  searchResults.innerHTML = '<div class="stm-search-item" style="color: var(--stm-text-muted);">No students found</div>';
                } else {
                  searchResults.innerHTML = data.map(student =>
                    `<a href="/students/${encodeURIComponent(student.id)}/statements" class="stm-search-item">
                      <strong>${escapeHtml(student.first_name)} ${escapeHtml(student.surname)}</strong>
                      <br><small style="color: var(--stm-text-muted);">${escapeHtml(student.student_code)} · ${escapeHtml(student.class_name || '')}</small>
                    </a>`
                  ).join('');
                }
                searchResults.classList.add('show');
              })
              .catch(err => {
                console.error('Search error:', err);
                searchResults.classList.remove('show');
              });
          }, 300);
        });

        searchInput.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') searchResults.classList.remove('show');
        });

        document.addEventListener('click', function (e) {
          if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.classList.remove('show');
          }
        });
      }

      function initReportForm() {
        const reportForm = document.getElementById('reportForm');
        if (!reportForm) return;
        const submitBtn = document.getElementById('reportSubmit');

        reportForm.addEventListener('submit', function (e) {
          e.preventDefault();
          const formData = new FormData(this);
          const original = submitBtn.innerHTML;
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin" aria-hidden="true"></i> Preparing…';

          fetch(this.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          })
            .then(response => {
              if (!response.ok) throw new Error('HTTP ' + response.status);
              return response.blob();
            })
            .then(blob => {
              const url = window.URL.createObjectURL(blob);
              const a = document.createElement('a');
              a.href = url;
              a.download = `statement_{{ $student->student_code }}_${Date.now()}.${formData.get('format')}`;
              document.body.appendChild(a);
              a.click();
              a.remove();
              window.URL.revokeObjectURL(url);
              const modal = bootstrap.Modal.getInstance(document.getElementById('generateReportModal'));
              if (modal) modal.hide();
            })
            .catch(err => {
              console.error('Report generation error:', err);
            })
            .finally(() => {
              submitBtn.disabled = false;
              submitBtn.innerHTML = original;
            });
        });
      }
    })();
  </script>
@endsection
