@extends('layouts/contentNavbarLayout')

@section('title', 'Attendance Plans')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-style')
  {{-- Shared look comes from the SP page kit in glass.css; only the plan table, charts and overview figures live here. --}}
  <style>
    .pln-charts { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 1rem; margin-bottom: 1rem; align-items: stretch; }
    .pln-charts > .sp-box { display: flex; flex-direction: column; }
    .pln-charts .sp-box-body { flex: 1 1 auto; }
    .pln-ov { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: .75rem; }
    .pln-ov > div { padding: .6rem .75rem; background: var(--tk-surface-2); border-radius: 10px; }
    .pln-ov-val { font-size: 1.2rem; font-weight: 700; color: var(--tk-ink); font-variant-numeric: tabular-nums; line-height: 1.2; }
    .pln-ov-val.is-empty { color: var(--tk-ink-3); }
    .pln-ov-lbl { font-size: .75rem; color: var(--tk-ink-3); margin-top: .15rem; }
    .pln-charts .sp-empty { border: 0; background: transparent; padding: 2rem 1rem; }
    .sp-page .pln-period .dropdown-item.active { font-weight: 600; }

    .pln-count { font-size: .8125rem; color: var(--tk-ink-3); }
    .pln-list .sp-box-body { padding-bottom: .25rem; }
    .pln-list .sp-filters { margin-bottom: .75rem; }
    .pln-table-wrap { overflow-x: auto; }
    .pln-table { width: 100%; border-collapse: collapse; }
    .pln-table th { padding: .6rem 1rem; font-size: .75rem; font-weight: 600; color: var(--tk-ink-3); text-align: left; white-space: nowrap; background: var(--tk-surface-2); border-top: 1px solid var(--tk-border); border-bottom: 1px solid var(--tk-border); }
    .pln-table td { padding: .75rem 1rem; border-bottom: 1px solid var(--tk-border); vertical-align: middle; color: var(--tk-ink-2); }
    .pln-table tbody tr:last-child td { border-bottom: 0; }
    .pln-table tbody tr:hover td { background: var(--tk-surface-2); }
    .pln-table .sp-empty { border: 0; background: transparent; }
    .pln-student { display: flex; align-items: center; gap: .65rem; min-width: 190px; }
    .pln-student .sp-ava { width: 36px; height: 36px; font-size: .75rem; }
    .pln-name { font-weight: 600; color: var(--tk-ink); }
    .pln-name:hover { color: var(--tk-primary); }
    .pln-sub { font-size: .75rem; color: var(--tk-ink-3); }
    .pln-rate { font-weight: 600; color: var(--tk-ink); font-variant-numeric: tabular-nums; }
    .pln-prog { min-width: 140px; }
    .pln-prog-row { display: flex; align-items: center; gap: .5rem; }
    .pln-bar { flex: 1 1 auto; height: 6px; border-radius: 999px; background: var(--tk-surface-2); box-shadow: inset 0 0 0 1px var(--tk-border); overflow: hidden; }
    .pln-bar > span { display: block; height: 100%; border-radius: inherit; background: var(--tk-ok); }
    .pln-bar > span.down { background: var(--tk-bad); }
    .pln-pct { font-size: .75rem; font-weight: 600; color: var(--tk-ink-2); font-variant-numeric: tabular-nums; min-width: 2.5rem; text-align: right; }
    .pln-delta { font-size: .75rem; font-weight: 600; font-variant-numeric: tabular-nums; color: var(--tk-ok); }
    .pln-delta.down { color: var(--tk-bad); }
    .pln-when { white-space: nowrap; color: var(--tk-ink); }
    .pln-when-sub { font-size: .75rem; color: var(--tk-ink-3); }
    .pln-when-sub.late { color: var(--tk-bad); font-weight: 600; }
    .pln-act { width: 32px; padding: 0; justify-content: center; }
    .pln-table + .sp-pager, .pln-list > .sp-pager { border-top: 1px solid var(--tk-border); }

    @media (max-width: 991.98px) {
      .pln-charts { grid-template-columns: 1fr; }
    }
    @media (max-width: 575.98px) {
      .pln-ov { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .pln-charts .sp-box > header { flex-wrap: wrap; }
    }
  </style>
@endsection

@section('content')
<div class="sp-page">
  <x-sp.page-header eyebrow="Attendance" title="Attendance plans" lede="Monitor and manage student attendance improvement plans">
    <x-slot:actions>
      <a href="{{ route('attendance.index') }}" class="sp-button sp-quiet"><i class="bx bx-arrow-back" aria-hidden="true"></i> Back</a>
      <a href="{{ route('attendance.plans.create') }}" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> New plan</a>
    </x-slot:actions>
  </x-sp.page-header>

  <div data-flash-slot></div>

  <section class="sp-stats" aria-label="Summary">
    <x-sp.stat :value="number_format($stats['total_plans'])" label="Total plans" />
    <div class="sp-stat">
      <span class="sp-num">{{ number_format($stats['active_plans']) }}@if ($stats['total_plans'] > 0) <small>{{ round(($stats['active_plans'] / $stats['total_plans']) * 100) }}%</small>@endif</span>
      <span class="sp-lbl">Active</span>
    </div>
    <x-sp.stat :value="number_format($stats['requiring_review'])" label="Due for review" />
    <x-sp.stat :value="number_format($stats['overdue_plans'])" label="Overdue" />
  </section>

  <div class="pln-charts">
    <x-sp.box title="Improvement overview" id="plnOverviewH">
      <x-slot:actions>
        <div class="dropdown pln-period">
          <button class="sp-button sp-quiet sp-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bx bx-calendar" aria-hidden="true"></i>
            <span id="currentPeriod">Last 30 days</span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item period-filter" href="#" data-period="7days">Last 7 days</a></li>
            <li><a class="dropdown-item period-filter active" href="#" data-period="30days" aria-current="true">Last 30 days</a></li>
            <li><a class="dropdown-item period-filter" href="#" data-period="3months">Last 3 months</a></li>
            <li><a class="dropdown-item period-filter" href="#" data-period="6months">Last 6 months</a></li>
          </ul>
        </div>
      </x-slot:actions>

      @php $hasPlans = ($improvementStats['total_plans'] ?? $stats['total_plans']) > 0; @endphp
      <div class="pln-ov" aria-live="polite">
        <div>
          <div class="pln-ov-val {{ $hasPlans ? '' : 'is-empty' }}" data-ov="avg_improvement">{{ $hasPlans ? $improvementStats['avg_improvement'] . '%' : '—' }}</div>
          <div class="pln-ov-lbl">Avg improvement</div>
        </div>
        <div>
          <div class="pln-ov-val {{ $hasPlans ? '' : 'is-empty' }}" data-ov="success_rate">{{ $hasPlans ? $improvementStats['success_rate'] . '%' : '—' }}</div>
          <div class="pln-ov-lbl">Success rate</div>
        </div>
        <div>
          <div class="pln-ov-val {{ $stats['total_plans'] > 0 ? '' : 'is-empty' }}" data-ov="avg_current_rate">{{ $stats['total_plans'] > 0 ? $stats['avg_current_rate'] . '%' : '—' }}</div>
          <div class="pln-ov-lbl">Avg current rate</div>
        </div>
        <div>
          <div class="pln-ov-val {{ $stats['total_plans'] > 0 ? '' : 'is-empty' }}" data-ov="avg_target_rate">{{ $stats['total_plans'] > 0 ? $stats['avg_target_rate'] . '%' : '—' }}</div>
          <div class="pln-ov-lbl">Avg target rate</div>
        </div>
      </div>
      <div id="attendanceProgressChart" role="img" aria-label="Plans created per day"></div>
      <div class="sp-empty" id="progressEmpty" hidden>
        <div class="ico"><i class="bx bx-line-chart" aria-hidden="true"></i></div>
        <h2 class="pln-empty-title">No plans created in this period</h2>
        <p data-empty-text>Plans you create will show here day by day.</p>
      </div>
    </x-sp.box>

    <x-sp.box title="Plan distribution" id="plnDistH">
      @if ($stats['total_plans'] > 0)
        <div id="planDistributionChart" role="img"
             aria-label="{{ $stats['active_plans'] }} active of {{ $stats['total_plans'] }} plans"></div>
      @else
        <x-sp.empty icon="bx-pie-chart-alt-2" title="No plans yet" text="Once you create plans, this shows how many are active." />
      @endif
    </x-sp.box>
  </div>

  <section class="sp-box pln-list" aria-labelledby="plnListH">
    <header>
      <h2 id="plnListH">Plans</h2>
      <span class="pln-count">{{ number_format($plans->total()) }} {{ \Illuminate\Support\Str::plural('plan', $plans->total()) }}</span>
    </header>
    <div class="sp-box-body">
      <div class="sp-filters" role="group" aria-label="Filter plans">
        <label class="visually-hidden" for="statusFilter">Status</label>
        <select id="statusFilter" class="sp-ctl">
          <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All statuses</option>
          <option value="active" {{ $status == 'active' ? 'selected' : '' }}>Active</option>
          <option value="completed" {{ $status == 'completed' ? 'selected' : '' }}>Completed</option>
          <option value="paused" {{ $status == 'paused' ? 'selected' : '' }}>Paused</option>
          <option value="cancelled" {{ $status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>

        <label class="visually-hidden" for="priorityFilter">Priority</label>
        <select id="priorityFilter" class="sp-ctl">
          <option value="all" {{ $priority == 'all' ? 'selected' : '' }}>All priorities</option>
          <option value="critical" {{ $priority == 'critical' ? 'selected' : '' }}>Critical (&lt;60%)</option>
          <option value="high" {{ $priority == 'high' ? 'selected' : '' }}>High (60–74%)</option>
          <option value="medium" {{ $priority == 'medium' ? 'selected' : '' }}>Medium (75–84%)</option>
          <option value="low" {{ $priority == 'low' ? 'selected' : '' }}>Low (≥85%)</option>
        </select>

        <label class="visually-hidden" for="planTypeFilter">Plan type</label>
        <select id="planTypeFilter" class="sp-ctl">
          <option value="all" {{ $planType == 'all' ? 'selected' : '' }}>All plan types</option>
          <option value="improvement" {{ $planType == 'improvement' ? 'selected' : '' }}>Improvement</option>
          <option value="monitoring" {{ $planType == 'monitoring' ? 'selected' : '' }}>Monitoring</option>
          <option value="intervention" {{ $planType == 'intervention' ? 'selected' : '' }}>Intervention</option>
          <option value="reintegration" {{ $planType == 'reintegration' ? 'selected' : '' }}>Reintegration</option>
          <option value="early_warning" {{ $planType == 'early_warning' ? 'selected' : '' }}>Early warning</option>
        </select>

        <button type="button" id="applyFilters" class="sp-button sp-quiet">
          <i class="bx bx-filter" aria-hidden="true"></i> Apply
        </button>
      </div>
    </div>

    <div class="pln-table-wrap">
      <table class="pln-table" id="plansTable">
        <thead>
        <tr>
          <th scope="col">Student</th>
          <th scope="col">Plan type</th>
          <th scope="col">Current</th>
          <th scope="col">Target</th>
          <th scope="col">Progress</th>
          <th scope="col">Next review</th>
          <th scope="col">Status</th>
          <th scope="col">Priority</th>
          <th scope="col"><span class="visually-hidden">Actions</span></th>
        </tr>
        </thead>
        <tbody>
        @forelse($plans as $plan)
          @php
            $currentRate = $plan->getCurrentAttendanceRate();
            $improvement = $currentRate - $plan->current_attendance_rate;
            $progressPercent = $plan->target_attendance_rate > $plan->current_attendance_rate
                ? min(100, max(0, (($currentRate - $plan->current_attendance_rate) / ($plan->target_attendance_rate - $plan->current_attendance_rate)) * 100))
                : 100;
            $priority = $plan->priority_level;
            $priorityClass = [
                'critical' => 'bad',
                'high' => 'warn',
                'medium' => 'info',
                'low' => 'on',
            ][$priority] ?? 'off';
            $statusClass = [
                'active' => 'on',
                'completed' => 'info',
                'paused' => 'warn',
                'cancelled' => 'off',
            ][$plan->status] ?? 'off';
            $studentName = trim(($plan->student->first_name ?? '') . ' ' . ($plan->student->surname ?? ''));
            $className = trim(($plan->student->class->level_name ?? '') . ' ' . ($plan->student->class->name ?? ''));
          @endphp
          <tr>
            <td>
              <div class="pln-student">
                <span class="sp-ava" data-tone="{{ ($plan->student->id ?? 0) % 5 }}" aria-hidden="true">{{ mb_substr($plan->student->first_name ?? '', 0, 1) }}{{ mb_substr($plan->student->surname ?? '', 0, 1) }}</span>
                <div>
                  <a class="pln-name" href="{{ route('attendance.plans.show', $plan->id) }}">{{ $studentName }}</a>
                  @if ($className !== '')<div class="pln-sub">{{ $className }}</div>@endif
                </div>
              </div>
            </td>
            <td><span class="sp-chip">{{ ucfirst(str_replace('_', ' ', $plan->plan_type)) }}</span></td>
            <td><span class="pln-rate">{{ $plan->current_attendance_rate }}%</span></td>
            <td><span class="pln-rate">{{ $plan->target_attendance_rate }}%</span></td>
            <td>
              <div class="pln-prog">
                <div class="pln-prog-row">
                  <div class="pln-bar" role="progressbar" aria-label="Progress toward target" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($progressPercent) }}">
                    <span class="{{ $improvement >= 0 ? '' : 'down' }}" style="width: {{ $progressPercent }}%"></span>
                  </div>
                  <span class="pln-pct">{{ round($progressPercent) }}%</span>
                </div>
                <span class="pln-delta {{ $improvement >= 0 ? '' : 'down' }}">{{ $improvement >= 0 ? '+' : '' }}{{ round($improvement, 1) }}% since start</span>
              </div>
            </td>
            <td>
              @if($plan->next_review_date)
                <div class="pln-when">{{ $plan->next_review_date->format('M d, Y') }}</div>
                @if($plan->next_review_date->isPast())
                  <div class="pln-when-sub late">Overdue</div>
                @else
                  <div class="pln-when-sub">{{ $plan->next_review_date->diffForHumans() }}</div>
                @endif
              @else
                <span class="pln-when-sub">Not set</span>
              @endif
            </td>
            <td><span class="sp-pill {{ $statusClass }}">{{ ucfirst($plan->status) }}</span></td>
            <td><span class="sp-pill {{ $priorityClass }}">{{ ucfirst($priority) }}</span></td>
            <td>
              <div class="dropdown">
                <button type="button" class="sp-button sp-plain sp-sm pln-act" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $studentName }}">
                  <i class="bx bx-dots-vertical-rounded" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li>
                    <a class="dropdown-item" href="{{ route('attendance.plans.show', $plan->id) }}">
                      <i class="bx bx-show me-2" aria-hidden="true"></i>View details
                    </a>
                  </li>
                  @if($plan->status === 'active')
                    <li>
                      <a class="dropdown-item" href="{{ route('attendance.plans.check-in', $plan->id) }}">
                        <i class="bx bx-calendar-check me-2" aria-hidden="true"></i>Daily check-in
                      </a>
                    </li>
                    <li>
                      <button type="button" class="dropdown-item update-progress-btn" data-plan-id="{{ $plan->id }}">
                        <i class="bx bx-edit me-2" aria-hidden="true"></i>Update progress
                      </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <button type="button" class="dropdown-item change-status-btn" data-plan-id="{{ $plan->id }}" data-status="paused">
                        <i class="bx bx-pause me-2" aria-hidden="true"></i>Pause plan
                      </button>
                    </li>
                    <li>
                      <button type="button" class="dropdown-item complete-plan-btn" data-plan-id="{{ $plan->id }}">
                        <i class="bx bx-check me-2" aria-hidden="true"></i>Mark complete
                      </button>
                    </li>
                  @endif
                  @if($plan->status === 'paused')
                    <li>
                      <button type="button" class="dropdown-item change-status-btn" data-plan-id="{{ $plan->id }}" data-status="active">
                        <i class="bx bx-play me-2" aria-hidden="true"></i>Resume plan
                      </button>
                    </li>
                  @endif
                </ul>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9">
              <x-sp.empty icon="bx-calendar-x" title="No plans match" text="Change the filters, or create a plan for a student whose attendance needs follow-up.">
                <a href="{{ route('attendance.plans.create') }}" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> New plan</a>
              </x-sp.empty>
            </td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    @if ($plans->total() > 0)
      <x-sp.pager :paginator="$plans" />
    @endif
  </section>
</div>

{{-- Update progress --}}
<div class="modal fade sp-dialog" id="updateProgressModal" tabindex="-1" aria-labelledby="updateProgressTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="updateProgressTitle">Update plan progress</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="updateProgressForm" novalidate>
        <div class="modal-body">
          <div class="sp-fld">
            <label for="progress_notes">Progress notes <span class="req" aria-hidden="true">*</span></label>
            <textarea name="progress_notes" id="progress_notes" class="sp-ctl" rows="4"
                      placeholder="Describe the student's progress" required></textarea>
          </div>
          <div class="sp-fld">
            <label for="next_review_date">Next review date <span class="opt">optional</span></label>
            <input type="date" name="next_review_date" id="next_review_date" class="sp-ctl">
          </div>
          <div data-modal-msg></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="sp-button sp-go">Save progress</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Complete plan --}}
<div class="modal fade sp-dialog" id="completePlanModal" tabindex="-1" aria-labelledby="completePlanTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="completePlanTitle">Complete this plan?</h2>
          <p>The plan is marked as completed. Add final notes about how it went.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="completePlanForm" novalidate>
        <div class="modal-body">
          <div class="sp-fld">
            <label for="completion_notes">Completion notes <span class="opt">optional</span></label>
            <textarea name="completion_notes" id="completion_notes" class="sp-ctl" rows="4"
                      placeholder="Describe the outcome and any recommendations"></textarea>
          </div>
          <div data-modal-msg></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="sp-button sp-go">Mark as complete</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Confirm status change --}}
<div class="modal fade sp-dialog" id="statusConfirmModal" tabindex="-1" aria-labelledby="statusConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="statusConfirmTitle">Pause this plan?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0" data-confirm-text></p>
        <div data-modal-msg></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="sp-button sp-go" data-confirm>Pause plan</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var URLS = {
    analytics: @json(route('attendance.plans.analytics')),
    index: @json(route('attendance.plans.index')),
    progress: @json(route('attendance.plans.update-progress', '__ID__')),
    complete: @json(route('attendance.plans.complete', '__ID__')),
    status: @json(route('attendance.plans.change-status', '__ID__'))
  };
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var stats = @json(['active' => (int) $stats['active_plans'], 'total' => (int) $stats['total_plans']]);
  var currentPlanId = null;

  function urlFor(kind, id) { return URLS[kind].replace('__ID__', encodeURIComponent(id)); }
  function cssVar(name) { return getComputedStyle(document.querySelector('.sp-page') || document.body).getPropertyValue(name).trim(); }
  function notify(type, message, opts) { window.spToast && window.spToast({ danger: 'error', fail: 'error', warn: 'warning' }[type] || type, message, opts); }

  function modalMessage(modal) {
    var slot = modal.querySelector('[data-modal-msg]');
    if (slot) slot.textContent = '';
  }

  /* PUT JSON, resolve with data or reject with a readable message */
  function putJson(url, payload) {
    return fetch(url, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf
      },
      body: JSON.stringify(payload)
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        if (res.ok && data.success) return data;
        var msg = data.message;
        if (data.errors) {
          var first = Object.keys(data.errors)[0];
          if (first) msg = data.errors[first][0];
        }
        if (res.status === 419) msg = 'Your session expired. Reload the page and try again.';
        throw new Error(msg || 'Something went wrong. Please try again.');
      });
    }, function () {
      throw new Error('Could not reach the server. Check your connection and try again.');
    });
  }

  function busy(btn, on) {
    if (!btn) return;
    btn.disabled = on;
    btn.setAttribute('aria-busy', on ? 'true' : 'false');
  }

  function succeedAndReload(modalEl, message) {
    if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    location.reload();
  }

  /* ---------- Filters ---------- */
  document.getElementById('applyFilters').addEventListener('click', function () {
    var params = new URLSearchParams();
    var status = document.getElementById('statusFilter').value;
    var priority = document.getElementById('priorityFilter').value;
    var planType = document.getElementById('planTypeFilter').value;
    if (status !== 'all') params.append('status', status);
    if (priority !== 'all') params.append('priority', priority);
    if (planType !== 'all') params.append('plan_type', planType);
    var qs = params.toString();
    window.location.href = URLS.index + (qs ? '?' + qs : '');
  });

  /* ---------- Row actions ---------- */
  var progressModal = document.getElementById('updateProgressModal');
  var completeModal = document.getElementById('completePlanModal');
  var confirmModal = document.getElementById('statusConfirmModal');
  var pendingStatus = null;

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.update-progress-btn, .complete-plan-btn, .change-status-btn');
    if (!btn) return;
    currentPlanId = btn.dataset.planId;
    if (btn.classList.contains('update-progress-btn')) {
      bootstrap.Modal.getOrCreateInstance(progressModal).show();
    } else if (btn.classList.contains('complete-plan-btn')) {
      bootstrap.Modal.getOrCreateInstance(completeModal).show();
    } else {
      pendingStatus = btn.dataset.status;
      var resume = pendingStatus === 'active';
      confirmModal.querySelector('.modal-title').textContent = resume ? 'Resume this plan?' : 'Pause this plan?';
      confirmModal.querySelector('[data-confirm-text]').textContent = resume
        ? 'The plan becomes active again and shows up in reviews.'
        : 'The plan stops counting as active until you resume it.';
      confirmModal.querySelector('[data-confirm]').textContent = resume ? 'Resume plan' : 'Pause plan';
      bootstrap.Modal.getOrCreateInstance(confirmModal).show();
    }
  });

  document.getElementById('updateProgressForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var notes = document.getElementById('progress_notes');
    if (!notes.value.trim()) {
      modalMessage(progressModal, 'Add a progress note before saving.');
      notes.focus();
      return;
    }
    var submit = this.querySelector('[type="submit"]');
    busy(submit, true);
    modalMessage(progressModal, '');
    putJson(urlFor('progress', currentPlanId), {
      progress_notes: notes.value,
      next_review_date: document.getElementById('next_review_date').value || null
    }).then(function (data) {
      succeedAndReload(progressModal, data.message || 'Progress saved.');
    }).catch(function (err) {
      modalMessage(progressModal, err.message);
    }).finally(function () { busy(submit, false); });
  });

  document.getElementById('completePlanForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var submit = this.querySelector('[type="submit"]');
    busy(submit, true);
    modalMessage(completeModal, '');
    putJson(urlFor('complete', currentPlanId), {
      completion_notes: document.getElementById('completion_notes').value || null
    }).then(function (data) {
      succeedAndReload(completeModal, data.message || 'Plan completed.');
    }).catch(function (err) {
      modalMessage(completeModal, err.message);
    }).finally(function () { busy(submit, false); });
  });

  confirmModal.querySelector('[data-confirm]').addEventListener('click', function () {
    var btn = this;
    busy(btn, true);
    modalMessage(confirmModal, '');
    putJson(urlFor('status', currentPlanId), { status: pendingStatus }).then(function (data) {
      succeedAndReload(confirmModal, data.message || 'Plan updated.');
    }).catch(function (err) {
      modalMessage(confirmModal, err.message);
    }).finally(function () { busy(btn, false); });
  });

  document.querySelectorAll('.modal').forEach(function (modal) {
    modal.addEventListener('hidden.bs.modal', function () {
      var form = modal.querySelector('form');
      if (form) form.reset();
      modalMessage(modal, '');
      currentPlanId = null;
      pendingStatus = null;
    });
  });

  /* ---------- Charts ---------- */
  if (typeof ApexCharts === 'undefined') return;

  var progressEl = document.getElementById('attendanceProgressChart');
  var progressEmpty = document.getElementById('progressEmpty');
  var progressChart = null;
  var donutEl = document.getElementById('planDistributionChart');
  var donutChart = null;
  var lastSeries = null;
  var PERIOD_DAYS = { '7days': 7, '30days': 30, '3months': 91, '6months': 182 };
  var fmtDay = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short' });

  function isoDay(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  /* trend arrives as {"YYYY-MM-DD": n} or [] when empty; fill gaps with 0 */
  function buildSeries(trend, period) {
    var counts = (trend && !Array.isArray(trend)) ? trend : {};
    var days = PERIOD_DAYS[period] || 30;
    var weekly = days > 31;
    var today = new Date();
    today.setHours(0, 0, 0, 0);
    var points = [];
    var total = 0;
    for (var i = days; i >= 0; i--) {
      var d = new Date(today);
      d.setDate(today.getDate() - i);
      var n = Number(counts[isoDay(d)] || 0);
      total += n;
      if (weekly && points.length && (days - i) % 7 !== 0) {
        points[points.length - 1].y += n;
      } else {
        points.push({ x: fmtDay.format(d) + (weekly ? ' wk' : ''), y: n });
      }
    }
    return { points: points, total: total, weekly: weekly };
  }

  function renderProgress(series) {
    lastSeries = series;
    var empty = series.total === 0;
    progressEmpty.hidden = !empty;
    progressEl.hidden = empty;
    if (empty) {
      if (progressChart) { progressChart.destroy(); progressChart = null; }
      return;
    }
    progressEl.setAttribute('aria-label', series.total + ' plans created, shown per ' + (series.weekly ? 'week' : 'day'));
    var ink = cssVar('--tk-ink-3');
    var opts = {
      series: [{ name: 'Plans created', data: series.points }],
      chart: { height: 280, type: 'area', toolbar: { show: false }, fontFamily: 'inherit', foreColor: ink, zoom: { enabled: false } },
      colors: [cssVar('--tk-primary')],
      dataLabels: { enabled: false },
      stroke: { curve: 'straight', width: 2 },
      fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02, stops: [0, 100] } },
      markers: { size: 0, hover: { size: 5 } },
      grid: { borderColor: cssVar('--tk-border'), strokeDashArray: 4 },
      xaxis: { type: 'category', tickAmount: 8, labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: ink, fontSize: '12px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
      yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); }, style: { colors: ink, fontSize: '12px' } } },
      tooltip: { theme: document.body.dataset.theme === 'dark' ? 'dark' : 'light', y: { formatter: function (v) { return v + (v === 1 ? ' plan' : ' plans'); } } },
      legend: { show: false }
    };
    if (progressChart) progressChart.destroy();
    progressChart = new ApexCharts(progressEl, opts);
    progressChart.render();
  }

  function setStat(key, value, hasData) {
    var el = document.querySelector('[data-ov="' + key + '"]');
    if (!el) return;
    var ok = hasData && value !== null && value !== undefined;
    el.textContent = ok ? value + '%' : '—';
    el.classList.toggle('is-empty', !ok);
  }

  var periodLinks = document.querySelectorAll('.period-filter');
  var loadToken = 0;

  function loadPeriod(period, label) {
    var token = ++loadToken;
    periodLinks.forEach(function (a) {
      var on = a.dataset.period === period;
      a.classList.toggle('active', on);
      if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
    });
    if (label) document.getElementById('currentPeriod').textContent = label;
    progressEl.setAttribute('aria-busy', 'true');

    fetch(URLS.analytics + '?period=' + encodeURIComponent(period), {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.json();
    }).then(function (data) {
      if (token !== loadToken) return;
      var imp = data.improvement || {};
      var st = data.stats || {};
      setStat('avg_improvement', imp.avg_improvement, imp.total_plans > 0);
      setStat('success_rate', imp.success_rate, imp.total_plans > 0);
      setStat('avg_current_rate', st.avg_current_rate, st.total_plans > 0);
      setStat('avg_target_rate', st.avg_target_rate, st.total_plans > 0);
      renderProgress(buildSeries(data.trend, period));
    }).catch(function () {
      if (token !== loadToken) return;
      progressEl.hidden = true;
      progressEmpty.hidden = false;
      progressEmpty.querySelector('.pln-empty-title').textContent = 'Couldn’t load the chart';
      progressEmpty.querySelector('[data-empty-text]').textContent = 'Check your connection, then pick a period to try again.';
    }).finally(function () {
      if (token === loadToken) progressEl.removeAttribute('aria-busy');
    });
  }

  periodLinks.forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      progressEmpty.querySelector('.pln-empty-title').textContent = 'No plans created in this period';
      progressEmpty.querySelector('[data-empty-text]').textContent = 'Plans you create will show here day by day.';
      loadPeriod(a.dataset.period, a.textContent.trim());
    });
  });

  function renderDonut() {
    if (!donutEl || stats.total === 0) return;
    var active = stats.active;
    var other = Math.max(0, stats.total - active);
    var opts = {
      series: [active, other],
      chart: { height: 280, type: 'donut', fontFamily: 'inherit', foreColor: cssVar('--tk-ink-3') },
      labels: ['Active', 'Not active'],
      colors: [cssVar('--tk-ok'), cssVar('--tk-ink-3')],
      stroke: { width: 2, colors: [cssVar('--tk-raised')] },
      plotOptions: { pie: { donut: { size: '70%', labels: {
        show: true,
        name: { fontSize: '14px', fontWeight: 600 },
        value: { fontSize: '24px', fontWeight: 700, color: cssVar('--tk-ink') },
        total: { show: true, label: 'Total', fontSize: '12px', color: cssVar('--tk-ink-3'),
          formatter: function () { return stats.total; } }
      } } } },
      dataLabels: { enabled: false },
      tooltip: { y: { formatter: function (v) { return v + (v === 1 ? ' plan' : ' plans'); } } },
      legend: { position: 'bottom', fontWeight: 500, labels: { colors: cssVar('--tk-ink-2') } }
    };
    if (donutChart) donutChart.destroy();
    donutChart = new ApexCharts(donutEl, opts);
    donutChart.render();
  }

  renderDonut();
  loadPeriod('30days');

  /* Re-colour charts when the theme switches */
  new MutationObserver(function () {
    renderDonut();
    if (lastSeries) renderProgress(lastSeries);
  }).observe(document.body, { attributes: true, attributeFilter: ['data-theme'] });
});
</script>
@endsection
