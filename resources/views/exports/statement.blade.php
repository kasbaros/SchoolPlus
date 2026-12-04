@php
  use Carbon\Carbon;

  $totalFees = 0;
  $paidAmount = 0;
  $outstandingBalance = 0;
@endphp

  <!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Fees Statement</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
    }

    .invoice-preview-card {
      margin: 20px;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .app-brand-logo svg {
      height: 42px;
      width: 25px;
    }

    .text-heading {
      color: #566a7f;
    }

    .table > :not(caption) > * > * {
      padding: 0.75rem;
    }
  </style>
</head>
<body>
<div class="container">
  <div class="card invoice-preview-card p-sm-12 p-6">
    <div class="card-body invoice-preview-header rounded">
      <div
        class="d-flex justify-content-between flex-xl-row flex-md-column flex-sm-row flex-column align-items-xl-center align-items-md-start align-items-sm-center align-items-start">
        <div class="mb-xl-0 mb-6 text-heading">
          <div class="d-flex svg-illustration mb-6 gap-2 align-items-center">
            <span class="app-brand-logo demo">
              <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24"
                   style="fill: rgba(0, 0, 0, 1);transform: ;msFilter:;"><path
                  d="m20 8-6-6H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM9 19H7v-9h2v9zm4 0h-2v-6h2v6zm4 0h-2v-3h2v3zM14 9h-1V4l5 5h-4z"></path></svg>
            </span>
            <span class="app-brand-text demo fw-bold ms-50 lh-1">{{ config('variables.templateName') }}</span>
          </div>
          <p class="mb-2"></p>
          <p class="mb-2">123 School Street, City, State</p>
          <p class="mb-0">+1 (123) 456-7890</p>
        </div>
        <div>
          <h5 class="mb-6">Fees Statement for {{ $student->getFullNameAttribute() }}</h5>
          <div class="mb-1 text-heading">
            <span>Date Generated:</span>
            <span class="fw-medium">{{ now()->format('M d, Y') }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="card-body px-0">
      <div class="row">
        <div class="col-xl-6 col-md-12 col-sm-5 col-12 mb-xl-0 mb-md-6 mb-sm-0 mb-6">
          <h3>Student Information:</h3>
          <p class="mb-1">{{ $student->getFullNameAttribute() }}</p>
          <p class="mb-1">{{ $student->address }}</p>
          <p class="mb-0">{{ $student->contact_number }}</p>
        </div>

      </div>
    </div>

    <div class="table-responsive border border-bottom-0 border-top-0 rounded">
      <table class="table m-0">
        <thead>
        <tr>
          <th>Reference Number</th>
          <th>Transaction Date</th>
          <th>Transaction Type</th>
          <th>Amount</th>
          <th>Balance</th>
          <th>Narration</th>
        </tr>
        </thead>
        <tbody>
        @forelse($statements as $statement)
          @php
            $amount = $statement->amount;
            $balance = $statement->balance;
            $totalFees += $amount;
            if (strtolower($statement->transaction_type) == 'credit') {
              $paidAmount += $amount;
            }
            $outstandingBalance = $totalFees - $paidAmount;
          @endphp
          <tr>
            <td>{{ $statement->reference }}</td>
            <td>{{ Carbon::parse($statement->transaction_date)->format('M d, Y') }}</td>
            <td>
              @php
                $badgeClass = strtolower($statement->transaction_type) == 'credit' ? 'success' : 'danger';
              @endphp
              <span class="badge bg-{{ $badgeClass }}">
                  {{ $statement->description }}
                </span>
            </td>
            <td>{{ number_format($amount, 2) }}</td>
            <td>{{ number_format($balance, 2) }}</td>
            <td>{{ $statement->narration }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center">No statements available.</td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    <div class="card-body px-0">
      <div class="row">
        <div class="col-6">
          <table class="table table-borderless">
            <tbody>
            <tr>
              <td class="pe-4 text-heading">Total Fees:</td>
              <td class="fw-medium text-heading">${{ number_format($totalFees, 2) }}</td>
            </tr>
            <tr>
              <td class="pe-4 text-heading">Paid Amount:</td>
              <td class="text-heading">${{ number_format($paidAmount, 2) }}</td>
            </tr>
            <tr>
              <td class="pe-4 text-heading">Outstanding Balance:</td>
              <td class="fw-medium text-heading text-danger">${{ number_format($outstandingBalance, 2) }}</td>
            </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <hr class="mt-0 mb-6">
    <div class="card-body p-0">
      <div class="row">
        <div class="col-12">
          <span class="fw-medium text-heading">Note:</span>
          <span>This statement provides a detailed overview of all transactions related to student fees. Please contact the school administration for any discrepancies.</span>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
