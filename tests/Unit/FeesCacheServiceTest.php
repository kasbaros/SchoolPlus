<?php

namespace Tests\Unit;

use App\Services\fees\FeesCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class FeesCacheServiceTest extends TestCase
{
  public function test_clear_transaction_related_caches(): void
  {
    $service = new FeesCacheService();
    $schoolId = 1;
    $studentId = 2;

    // Test with studentId
    $service->clearTransactionRelatedCaches($schoolId, $studentId, 'payment');

    Cache::shouldHaveReceived('forget')->with("student_fees_{$studentId}");
    Cache::shouldHaveReceived('forget')->with("student_statements_{$studentId}");
    Cache::shouldHaveReceived('forget')->with("fees_summary_{$schoolId}");

    // Test without studentId (school-wide only)
    $service->clearTransactionRelatedCaches($schoolId, null, 'adjustment');

    Cache::shouldHaveReceived('forget')->with("fees_summary_{$schoolId}");
  }

  public function test_refresh_fees_index_cache()
  {
    $service = new FeesCacheService();
    $schoolId = 1;

    $service->refreshFeesIndexCache($schoolId);

    Cache::shouldHaveReceived('forget')->with("current_term_{$schoolId}");
    Cache::shouldHaveReceived('forget')->with("adjustment_options_{$schoolId}");
    Cache::shouldHaveReceived('forget')->with("classes_dropdown_{$schoolId}");
    Cache::shouldHaveReceived('forget')->with("fees_index_totals_{$schoolId}");

    Log::shouldHaveReceived('info')->with('Refreshed fees index caches', Mockery::any());
  }

  public function test_handle_batch_operation()
  {
    $service = new FeesCacheService();
    $schoolId = 1;
    $affectedStudentIds = [2, 3, 4];

    $service->handleBatchOperation($schoolId, $affectedStudentIds);

    foreach ($affectedStudentIds as $studentId) {
      Cache::shouldHaveReceived('forget')->with("student_fees_{$studentId}");
    }

    // Should also refresh index caches
    Cache::shouldHaveReceived('forget')->with("current_term_{$schoolId}");
    Cache::shouldHaveReceived('forget')->with("adjustment_options_{$schoolId}");
    Cache::shouldHaveReceived('forget')->with("classes_dropdown_{$schoolId}");
    Cache::shouldHaveReceived('forget')->with("fees_index_totals_{$schoolId}");

    Log::shouldHaveReceived('info')->with('Cleared caches after batch operation', Mockery::any());
  }

  protected function setUp(): void
  {
    parent::setUp();
    Cache::spy();
    Log::spy();
  }
}
