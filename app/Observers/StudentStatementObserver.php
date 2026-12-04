<?php


namespace App\Observers;

use App\Models\PaymentPlan;
use App\Models\StudentStatement;
use Illuminate\Support\Facades\Log;
use App\Services\fees\PaymentAllocationService;

class StudentStatementObserver
{
  public function __construct(
    protected PaymentAllocationService $allocationService
  )
  {
  }

  public function created(StudentStatement $statement): void
  {
    // Auto-allocate payments when created
    if ($statement->transaction_type === 'credit') {
      $this->allocationService->allocatePayment($statement);
    }
    $this->syncPlans($statement);
  }

  public function updated(StudentStatement $statement): void
  {
    if ($statement->wasChanged(['amount', 'transaction_type', 'category', 'reference', 'student_id'])) {
      $this->syncPlans($statement);
    }
  }

  public function deleted(StudentStatement $statement): void
  {
    // Allocations cascade delete via foreign key
    // But you might want to reallocate remaining payments
    $this->syncPlans($statement);
  }

  /** Keep payment plan progress in step with the ledger. Never blocks a payment. */
  private function syncPlans(StudentStatement $statement): void
  {
    if ($statement->transaction_type !== 'credit' && !$statement->wasChanged('transaction_type')) {
      return;
    }
    try {
      PaymentPlan::syncForStudent((int) $statement->student_id);
    } catch (\Throwable $e) {
      Log::warning('Payment plan sync failed', ['statement_id' => $statement->id, 'error' => $e->getMessage()]);
    }
  }
}
