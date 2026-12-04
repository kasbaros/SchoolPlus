@php use Carbon\Carbon; @endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'Payment Plan - ' . $student->first_name . ' ' . $student->surname)

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Student Payment Plan',
        'breadcrumbs' => [
            ['text' => 'Payment Plans', 'url' => route('payments.plans.index')],
            ['text' => $student->first_name . ' ' . $student->surname, 'url' => route('students.show', $student->id)],
            ['text' => 'Payment Plan', 'url' => '#'],
        ],
        'headerMessage' => 'Manage payment plan for ' . $student->first_name . ' ' . $student->surname,
        'iconToDisplay' => 'fas fa-credit-card',
    ])


    <div class="row">
      <div class="col-md-8">
        @if($existingPlans->isEmpty())
          <div class="card">
            <div class="card-body text-center">
              <i class="bx bx-calendar-plus text-muted mb-3" style="font-size:3rem" aria-hidden="true"></i>
              <h5>No Payment Plans Found</h5>
              <p class="text-muted">This student doesn't have any payment plans yet.</p>
              <a href="{{ route('payments.plan', ['student_id' => $student->id]) }}" class="sp-button sp-go"
                 data-plan-new data-student-id="{{ $student->id }}" data-student-name="{{ $student->first_name }} {{ $student->surname }}">
                <i class="bx bx-plus me-1" aria-hidden="true"></i>Create Payment Plan
              </a>
            </div>
          </div>
        @else
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h5 class="mb-0">Payment Plans</h5>
              <a href="{{ route('payments.plan', ['student_id' => $student->id]) }}" class="sp-button sp-go sp-sm"
                 data-plan-new data-student-id="{{ $student->id }}" data-student-name="{{ $student->first_name }} {{ $student->surname }}">
                <i class="bx bx-plus me-1" aria-hidden="true"></i>New Plan
              </a>
            </div>
            <div class="card-body">
              @foreach($existingPlans as $plan)
                @php $pct = min(100, $plan->progress_percentage); @endphp
                <div class="card mb-3">
                  <div class="card-body">
                    <h6 class="card-title d-flex align-items-center gap-2 flex-wrap">
                      Payment Plan #{{ $plan->id }}
                      @if($plan->is_overdue)
                        <span class="badge bg-label-danger">Overdue</span>
                      @else
                        <span class="badge bg-label-{{ ['active' => 'success', 'paused' => 'warning', 'completed' => 'primary'][$plan->status] ?? 'secondary' }}">{{ ucfirst($plan->status) }}</span>
                      @endif
                    </h6>
                    <div class="row g-3 small">
                      <div class="col-6 col-md-3">
                        <div class="text-muted">Total</div>
                        <strong>UGX {{ number_format($plan->total_amount) }}</strong>
                      </div>
                      <div class="col-6 col-md-3">
                        <div class="text-muted">Installment</div>
                        <strong>UGX {{ number_format($plan->installment_amount) }}</strong> {{ $plan->installment_frequency }}
                      </div>
                      <div class="col-6 col-md-3">
                        <div class="text-muted">Start date</div>
                        <strong>{{ $plan->start_date ? Carbon::parse($plan->start_date)->format('d M Y') : '—' }}</strong>
                      </div>
                      <div class="col-6 col-md-3">
                        <div class="text-muted">Next due</div>
                        @if($plan->next_payment_due && in_array($plan->status, ['active', 'paused'], true))
                          <strong class="{{ $plan->is_overdue ? 'text-danger' : '' }}">{{ $plan->next_payment_due->format('d M Y') }}</strong>
                        @else
                          <strong>—</strong>
                        @endif
                      </div>
                    </div>
                    <div class="progress mt-3 spl-progress" style="height: 6px;" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Paid {{ $pct }}%">
                      <div class="progress-bar bg-success" style="width: {{ $pct }}%"></div>
                    </div>
                    <div class="small text-muted mt-1">
                      UGX {{ number_format($plan->amount_paid) }} paid of UGX {{ number_format($plan->total_amount) }} · UGX {{ number_format($plan->remaining_amount) }} left
                      @if($plan->status === 'active' && $plan->estimated_payments_remaining)
                        · about {{ $plan->estimated_payments_remaining }} {{ \Illuminate\Support\Str::plural('installment', $plan->estimated_payments_remaining) }} to go
                      @endif
                    </div>
                    @if($plan->notes)
                      <p class="text-muted small mt-2 mb-0" style="white-space: pre-line;">{{ $plan->notes }}</p>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </div>

      <div class="col-md-4">
        <div class="card">
          <div class="card-header">
            <h6 class="mb-0">Student Financial Summary</h6>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <strong>Current Balance:</strong><br>
              UGX {{ number_format($student->fees_balance ?? 0) }}
            </div>
            <div class="mb-3">
              <strong>Total Amount Due:</strong><br>
              UGX {{ number_format($student->current_amount_due ?? 0) }}
            </div>
            <div class="mb-3">
              <strong>Payment Status:</strong><br>
              @if(($student->fees_balance ?? 0) <= 0)
                <span class="badge bg-success">Fully Paid</span>
              @elseif(($student->fees_balance ?? 0) < ($student->current_amount_due ?? 0))
                <span class="badge bg-warning">Partial Payment</span>
              @else
                <span class="badge bg-danger">Outstanding</span>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <style>
    html body[data-theme="dark"] .spl-progress { background: rgba(148,163,184,.28); }
    html body[data-theme="dark"] .spl-progress .progress-bar { background: #6ee7b7 !important; }
  </style>
  @can('create payment plans')
    @include('content.payments._plan-modal')
  @endcan
@endsection
