@extends('layouts/contentNavbarLayout')

@section('title', 'Receipts')

@php
  $ugx = fn ($v) => number_format((float) $v, 0);
  $filtered = request()->hasAny(['q', 'method', 'status', 'cashier']);
@endphp

@section('page-style')
<style>
  .rcr-filters { display: grid; grid-template-columns: minmax(12rem, 2fr) repeat(5, minmax(8rem, 1fr)) auto; gap: .6rem; align-items: end; }
  @media (max-width: 1199.98px) { .rcr-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rcr-filters .rcr-q { grid-column: 1 / -1; } }
  .rcr-filters label { display: block; font-size: .72rem; font-weight: 600; color: var(--tk-muted, #64748B); margin-bottom: .25rem; }
  .rcr-sum { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; align-items: baseline; margin: 1rem 0 .25rem; font-size: .85rem; color: var(--tk-muted, #64748B); }
  .rcr-sum strong { color: var(--tk-text, #0F172A); font-size: 1.15rem; font-variant-numeric: tabular-nums; }
  body[data-theme="dark"] .rcr-sum strong { color: #E2E8F0; }
  .rcr-sum .rcr-m { display: inline-flex; gap: .35rem; }
  .rcr-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
  .rcr-table th { text-align: left; font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; color: var(--tk-muted, #64748B); font-weight: 700; padding: .6rem .75rem; border-bottom: 1px solid var(--tk-border, rgba(15,23,42,.1)); white-space: nowrap; }
  .rcr-table td { padding: .65rem .75rem; border-bottom: 1px solid var(--tk-border, rgba(15,23,42,.06)); vertical-align: middle; }
  .rcr-table tr:hover td { background: rgba(var(--brand-rgb), .04); }
  .rcr-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .rcr-no { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 600; color: var(--brand-text); text-decoration: none; white-space: nowrap; }
  .rcr-no:hover { text-decoration: underline; }
  .rcr-sub { display: block; font-size: .75rem; color: var(--tk-muted, #64748B); }
  .rcr-void td { opacity: .55; }
  .rcr-void .rcr-amt { text-decoration: line-through; }
  .rcr-badge { display: inline-block; padding: .1rem .45rem; border-radius: 999px; font-size: .68rem; font-weight: 700; background: rgba(185,28,28,.1); color: #B91C1C; }
  body[data-theme="dark"] .rcr-badge { color: #FCA5A5; }
  .rcr-wrap { overflow-x: auto; }
</style>
@endsection

@section('content')
<x-sp.page-header eyebrow="Fees" title="Receipts"
  lede="Every payment's receipt, numbered in order. Find one to print it again or cancel it." />

<x-sp.box title="Find receipts" id="rcrFindH">
  <form method="GET" class="rcr-filters" role="search">
    <div class="rcr-q">
      <label for="rcrQ">Number, payer, slip or student</label>
      <input id="rcrQ" type="search" name="q" class="form-control" value="{{ request('q') }}" placeholder="AZ-R000123, Nakato, AZ00569…">
    </div>
    <div>
      <label for="rcrFrom">Paid from</label>
      <input id="rcrFrom" type="date" name="from" class="form-control" value="{{ $from->format('Y-m-d') }}">
    </div>
    <div>
      <label for="rcrTo">to</label>
      <input id="rcrTo" type="date" name="to" class="form-control" value="{{ $to->format('Y-m-d') }}">
    </div>
    <div>
      <label for="rcrMethod">Method</label>
      <select id="rcrMethod" name="method" class="form-select">
        <option value="">All</option>
        @foreach ($methods as $k => $label)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $label }}</option>@endforeach
      </select>
    </div>
    <div>
      <label for="rcrCashier">Received by</label>
      <select id="rcrCashier" name="cashier" class="form-select">
        <option value="">Anyone</option>
        @foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected((string) request('cashier') === (string) $c->id)>{{ $c->name }}</option>@endforeach
      </select>
    </div>
    <div>
      <label for="rcrStatus">Status</label>
      <select id="rcrStatus" name="status" class="form-select">
        <option value="">All</option>
        <option value="issued" @selected(request('status') === 'issued')>Issued</option>
        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
      </select>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary" type="submit"><i class="bx bx-search me-1"></i>Find</button>
      @if ($filtered)<a class="btn btn-outline-secondary" href="{{ route('receipts.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">Clear</a>@endif
    </div>
  </form>

  <div class="rcr-sum" aria-live="polite">
    <span><strong>UGX {{ $ugx($totals->total ?? 0) }}</strong> received</span>
    <span>{{ (int) ($totals->issued ?? 0) }} receipts</span>
    @if ((int) ($totals->cancelled ?? 0))<span>{{ (int) $totals->cancelled }} cancelled</span>@endif
    @foreach ($byMethod as $m)
      <span class="rcr-m">{{ $methods[$m->method] ?? $m->method }} <b>{{ $ugx($m->total) }}</b></span>
    @endforeach
  </div>
</x-sp.box>

<x-sp.box title="{{ $from->format('j M Y') }} – {{ $to->format('j M Y') }}" id="rcrListH" class="mt-3">
  @if ($rows->isEmpty())
    <x-sp.empty icon="bx-receipt" title="No receipts here" text="Receipts appear as payments are recorded. Payments from before receipts existed get a number the first time you print them from the student's statement." />
  @else
    <div class="rcr-wrap">
      <table class="rcr-table">
        <thead>
          <tr><th>Receipt</th><th>Paid</th><th>Student</th><th>Paid by</th><th>Method</th><th>Received by</th><th class="num">Amount (UGX)</th></tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr class="{{ $r->isCancelled() ? 'rcr-void' : '' }}">
              <td><a class="rcr-no" href="{{ route('receipts.show', $r) }}">{{ $r->number }}</a>@if ($r->isCancelled()) <span class="rcr-badge">Cancelled</span>@endif</td>
              <td>{{ $r->paid_on->format('j M Y') }}</td>
              <td>{{ $r->student?->full_name }}<span class="rcr-sub">{{ $r->student?->student_code }}{{ $r->student?->class ? ' · ' . $r->student->class->display_name : '' }}</span></td>
              <td>{{ $r->payer_name ?: '—' }}@if ($r->payer_phone)<span class="rcr-sub">{{ $r->payer_phone }}</span>@endif</td>
              <td>{{ $r->method_name }}@if ($r->external_ref)<span class="rcr-sub">Ref {{ $r->external_ref }}</span>@endif</td>
              <td>{{ $r->received_by_name }}</td>
              <td class="num rcr-amt">{{ $ugx($r->amount) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <x-sp.pager :paginator="$rows" class="mt-3" />
  @endif
</x-sp.box>
@endsection
