<?php

namespace Tests\Feature;

use App\Models\Fees;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Services\fees\FeesCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FeesCacheStateTest extends TestCase
{
  use RefreshDatabase;

  protected $school;
  protected $term;
  protected $student;
  protected $feeCacheService;

  public function test_cache_state_through_operations()
  {
    // Make sure all caches start empty
    Cache::flush();

    // Pre-operation: populate all the caches we expect to manage
    $studentCacheKey = "student_fees_{$this->student->id}";
    $statementCacheKey = "student_statements_{$this->student->id}";
    $summaryCacheKey = "fees_summary_{$this->school->id}";
    $termCacheKey = "current_term_{$this->school->id}";

    Cache::put($studentCacheKey, 'student-data', 60);
    Cache::put($statementCacheKey, 'statement-data', 60);
    Cache::put($summaryCacheKey, 'summary-data', 60);
    Cache::put($termCacheKey, 'term-data', 60);

    // Check initial state - all caches should exist
    $this->assertTrue(Cache::has($studentCacheKey));
    $this->assertTrue(Cache::has($statementCacheKey));
    $this->assertTrue(Cache::has($summaryCacheKey));
    $this->assertTrue(Cache::has($termCacheKey));

    // Simulate a transaction-specific cache clear
    $this->feeCacheService->clearTransactionRelatedCaches(
      $this->school->id,
      $this->student->id,
      'payment'
    );

    // Student and payment caches should be cleared, but term cache should still exist
    $this->assertFalse(Cache::has($studentCacheKey));
    $this->assertFalse(Cache::has($statementCacheKey));
    $this->assertFalse(Cache::has($summaryCacheKey));
    $this->assertTrue(Cache::has($termCacheKey));

    // Repopulate student caches
    Cache::put($studentCacheKey, 'student-data', 60);
    Cache::put($statementCacheKey, 'statement-data', 60);
    Cache::put($summaryCacheKey, 'summary-data', 60);

    // Simulate a batch operation
    $this->feeCacheService->handleBatchOperation(
      $this->school->id,
      [$this->student->id]
    );

    // All caches should be cleared now
    $this->assertFalse(Cache::has($studentCacheKey));
    $this->assertFalse(Cache::has($statementCacheKey));
    $this->assertFalse(Cache::has($summaryCacheKey));
    $this->assertFalse(Cache::has($termCacheKey));
  }

  protected function setUp(): void
  {
    parent::setUp();

    // Create the school
    $this->school = School::factory()->create();

    // Create the term
    $this->term = Term::factory()->create([
      'school_id' => $this->school->id,
      'is_current' => true
    ]);

    // Create the student
    $this->student = Student::factory()->create([
      'school_id' => $this->school->id
    ]);

    // Create fees
    Fees::factory()->create([
      'school_id' => $this->school->id,
      'student_id' => $this->student->id,
      'term_id' => $this->term->id,
      'amount_paid' => 0,
      'amount_due' => 100000,
      'expected_amount' => 100000,
      'excess_amount' => 0
    ]);

    // Get the fee cache service
    $this->feeCacheService = app(FeesCacheService::class);
  }
}
