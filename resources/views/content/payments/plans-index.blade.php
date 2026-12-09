@extends('layouts/contentNavbarLayout')

@section('title', 'Payment Plans')

@section('content')
  @php
    $statusLabels = ['active' => 'Active', 'overdue' => 'Overdue', 'paused' => 'Paused', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    $badge = ['active' => 'success', 'paused' => 'warning', 'completed' => 'primary', 'cancelled' => 'secondary'];
    $filtered = $q !== '' || $status !== '';
  @endphp

  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Payment Plans',
        'breadcrumbs' => [
            ['text' => 'Fees', 'url' => route('fees.index')],
            ['text' => 'Payment Plans', 'url' => '#'],
        ],
        'headerMessage' => 'Every installment plan in the school, with what is left to pay and when the next payment is due.',
        'iconToDisplay' => 'fas fa-calendar-check',
    ])


    <div class="ppl-stats" role="list">
      <div class="ppl-stat" role="listitem">
        <span class="ppl-stat-label">Active plans</span>
        <span class="ppl-stat-value">{{ number_format($summary['active']) }}</span>
      </div>
      <div class="ppl-stat {{ $summary['overdue'] ? 'is-warn' : '' }}" role="listitem">
        <span class="ppl-stat-label">Overdue</span>
        <span class="ppl-stat-value">{{ number_format($summary['overdue']) }}</span>
      </div>
      <div class="ppl-stat" role="listitem">
        <span class="ppl-stat-label">Completed</span>
        <span class="ppl-stat-value">{{ number_format($summary['completed']) }}</span>
      </div>
      <div class="ppl-stat" role="listitem">
        <span class="ppl-stat-label">Still to collect</span>
        <span class="ppl-stat-value">UGX {{ number_format($summary['outstanding']) }}</span>
      </div>
    </div>

    <div class="card ppl-wrap">
      <form method="GET" action="{{ route('payments.plans.index') }}" class="ppl-filters card-header" role="search">
        <div class="ppl-search">
          <label for="ppl_q" class="visually-hidden">Search students</label>
          <i class="bx bx-search" aria-hidden="true"></i>
          <input type="search" id="ppl_q" name="q" value="{{ $q }}" class="form-control" placeholder="Search by student name or code" autocomplete="off">
        </div>
        <label for="ppl_status" class="visually-hidden">Status</label>
        <select id="ppl_status" name="status" class="form-select ppl-status">
          <option value="">All statuses</option>
          @foreach($statuses as $s)
            <option value="{{ $s }}" @selected($status === $s)>{{ $statusLabels[$s] }}</option>
          @endforeach
        </select>
        <button type="submit" class="sp-button sp-quiet">Filter</button>
        @if($filtered)
          <a href="{{ route('payments.plans.index') }}" class="ppl-clear">Clear</a>
        @endif
        @can('create payment plans')
          <a href="{{ route('payments.plan') }}" class="sp-button sp-go ppl-new" data-plan-new>
            <i class="bx bx-plus me-1" aria-hidden="true"></i>New plan
          </a>
        @endcan
      </form>

      @if($plans->isEmpty())
        <div class="card-body ppl-empty">
          <i class="bx bx-calendar-plus" aria-hidden="true"></i>
          @if($filtered)
            <h5>No plans match</h5>
            <p>Try another name, or <a href="{{ route('payments.plans.index') }}">show all plans</a>.</p>
          @else
            <h5>No payment plans yet</h5>
            <p>A plan splits a student's balance into weekly, monthly or quarterly installments.</p>
            @can('create payment plans')
              <a href="{{ route('payments.plan') }}" class="sp-button sp-go" data-plan-new>Create the first plan</a>
            @endcan
          @endif
        </div>
      @else
        <div class="table-responsive">
          <table class="table ppl-table mb-0">
            <thead>
              <tr>
                <th scope="col">Student</th>
                <th scope="col" class="text-end">Total</th>
                <th scope="col">Installment</th>
                <th scope="col">Progress</th>
                <th scope="col">Next due</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($plans as $plan)
                @php
                  $st = $plan->student;
                  $pct = min(100, $plan->progress_percentage);
                @endphp
                <tr>
                  <td>
                    @if($st)
                      <a href="{{ route('payments.plan.student', $st->id) }}" class="ppl-name">{{ $st->first_name }} {{ $st->surname }}</a>
                      <span class="ppl-sub">{{ $st->student_code }}@if($st->class) · {{ $st->class->name }}@endif</span>
                    @else
                      <span class="text-muted">Student removed</span>
                    @endif
                  </td>
                  <td class="text-end ppl-num">UGX {{ number_format($plan->total_amount) }}</td>
                  <td class="ppl-num">
                    UGX {{ number_format($plan->installment_amount) }}
                    <span class="ppl-sub">{{ ucfirst($plan->installment_frequency) }} from {{ optional($plan->start_date)->format('d M Y') ?? '—' }}</span>
                  </td>
                  <td>
                    <div class="ppl-progress" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Paid {{ $pct }}%">
                      <span style="width: {{ $pct }}%"></span>
                    </div>
                    <span class="ppl-sub">UGX {{ number_format($plan->amount_paid) }} paid · {{ $pct }}%</span>
                  </td>
                  <td>
                    @if($plan->next_payment_due && in_array($plan->status, ['active', 'paused'], true))
                      {{ $plan->next_payment_due->format('d M Y') }}
                      @if($plan->is_overdue)
                        <span class="ppl-sub ppl-late">{{ $plan->days_overdue }} {{ \Illuminate\Support\Str::plural('day', $plan->days_overdue) }} late</span>
                      @endif
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                  <td>
                    @if($plan->is_overdue)
                      <span class="badge bg-label-danger">Overdue</span>
                    @else
                      <span class="badge bg-label-{{ $badge[$plan->status] ?? 'secondary' }}">{{ ucfirst($plan->status) }}</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @if($plans->hasPages())
          <div class="card-footer">{{ $plans->onEachSide(1)->links('vendor.pagination.bootstrap-5') }}</div>
        @endif
      @endif
    </div>
  </div>

  @can('create payment plans')
    @include('content.payments._plan-modal')
  @endcan

  <style>
    .ppl-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .ppl-stat { display: flex; flex-direction: column; gap: 4px; padding: 14px 16px; border-radius: 10px; background: var(--tk-surface, #fff); border: 1px solid var(--tk-border, #e9ecef); }
    .ppl-stat-label { font-size: .8125rem; color: var(--tk-ink-3, #6b7480); }
    .ppl-stat-value { font-size: 1.25rem; font-weight: 600; color: var(--tk-ink, #1f2933); font-variant-numeric: tabular-nums; }
    .ppl-stat.is-warn { border-color: color-mix(in srgb, var(--tk-bad, #b91c1c) 35%, transparent); background: var(--tk-bad-soft, #fef2f2); }
    .ppl-stat.is-warn .ppl-stat-value { color: var(--tk-bad, #b91c1c); }
    .ppl-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .ppl-search { position: relative; flex: 1 1 240px; max-width: 360px; }
    .ppl-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--tk-ink-3, #6b7480); font-size: .8125rem; pointer-events: none; z-index: 2; }
    .ppl-search input { padding-left: 34px; }
    .ppl-status { width: auto; flex: 0 0 auto; }
    .ppl-clear { font-size: .875rem; }
    .ppl-new { margin-left: auto; }
    .ppl-table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: var(--tk-ink-3, #6b7480); white-space: nowrap; }
    .ppl-table td { vertical-align: top; color: var(--tk-ink-2, #4b5563); }
    .ppl-table a.ppl-name { font-weight: 600; color: var(--tk-primary, var(--brand-text)); }
    .ppl-table a.ppl-name:hover { text-decoration: underline; }
    .ppl-sub { display: block; font-size: .8125rem; color: var(--tk-ink-3, #6b7480); white-space: nowrap; }
    .ppl-late { color: var(--tk-bad, #b91c1c); }
    .ppl-num { font-variant-numeric: tabular-nums; white-space: nowrap; color: var(--tk-ink, #1f2933) !important; }
    .ppl-progress { width: 120px; height: 6px; border-radius: 3px; background: var(--tk-border, #e9ecef); overflow: hidden; margin: 6px 0 4px; }
    .ppl-progress span { display: block; height: 100%; border-radius: 3px; background: #16a34a; }
    .ppl-empty { text-align: center; padding: 48px 16px; }
    .ppl-empty i { font-size: 2rem; color: var(--tk-ink-3, #6b7480); margin-bottom: 12px; }
    .ppl-empty h5 { color: var(--tk-ink, #1f2933); }
    .ppl-empty p { color: var(--tk-ink-3, #6b7480); }

    /* Dark mode: the app sets body[data-theme="dark"], so Bootstrap's --bs-* values never switch. */
    html body[data-theme="dark"] .ppl-stat { background: rgba(17,24,39,.62); border-color: var(--tk-border); }
    html body[data-theme="dark"] .ppl-stat.is-warn { background: var(--tk-bad-soft); border-color: rgba(252,165,165,.35); }
    html body[data-theme="dark"] .ppl-filters { background: transparent; border-bottom: 1px solid var(--tk-border); }
    html body[data-theme="dark"] .ppl-filters :is(.form-control, .form-select) {
      background-color: rgba(15,23,42,.55); border-color: rgba(148,163,184,.22); color: var(--tk-ink);
    }
    html body[data-theme="dark"] .ppl-filters .form-control::placeholder { color: var(--tk-ink-3); }
    html body[data-theme="dark"] .ppl-filters .form-select option { background: #141c2b; color: var(--tk-ink); }
    html body[data-theme="dark"] .ppl-table { --bs-table-bg: transparent; --bs-table-color: var(--tk-ink-2); color: var(--tk-ink-2); }
    html body[data-theme="dark"] .ppl-table :is(th, td) { background: transparent; border-color: var(--tk-border); }
    html body[data-theme="dark"] .ppl-table thead th { background: var(--tk-surface-2); }
    html body[data-theme="dark"] .ppl-table tbody tr:hover td { background: rgba(148,163,184,.06); }
    html body[data-theme="dark"] .ppl-progress { background: var(--tk-border-strong); }
    html body[data-theme="dark"] .ppl-progress span { background: var(--tk-ok); }
    html body[data-theme="dark"] .ppl-table .badge.bg-label-success { background: var(--tk-ok-soft) !important; color: var(--tk-ok) !important; }
    html body[data-theme="dark"] .ppl-table .badge.bg-label-warning { background: var(--tk-warn-soft) !important; color: var(--tk-warn) !important; }
    html body[data-theme="dark"] .ppl-table .badge.bg-label-danger { background: var(--tk-bad-soft) !important; color: var(--tk-bad) !important; }
    html body[data-theme="dark"] .ppl-table .badge.bg-label-primary { background: var(--tk-primary-soft) !important; color: var(--tk-primary) !important; }
    html body[data-theme="dark"] .ppl-table .badge.bg-label-secondary { background: rgba(148,163,184,.14) !important; color: var(--tk-ink-2) !important; }
    html body[data-theme="dark"] .ppl-wrap .card-footer { border-color: var(--tk-border); }

    @media (max-width: 768px) {
      .ppl-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .ppl-search { max-width: none; }
      .ppl-new { margin-left: 0; }
    }
  </style>
@endsection
