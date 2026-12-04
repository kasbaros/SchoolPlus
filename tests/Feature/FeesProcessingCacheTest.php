<?php

namespace Tests\Feature;

use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\fees\FeesCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeesProcessingCacheTest extends TestCase
{
  use RefreshDatabase;

  protected $school;
  protected $term;
  protected $student;
  protected $user;
  protected $feesCalculationService;

  public function test_cache_is_cleared_after_payment_processing()
  {
    // Cache test data
    $cacheKey = "student_fees_{$this->student->id}";
    Cache::put($cacheKey, 'test-data', 60);

    // Ensure cache exists before payment
    $this->assertTrue(Cache::has($cacheKey));

    // Process a payment
    $this->feesCalculationService->processPayment(
      $this->student,
      50000,
      'TEST-REF-001',
      'Test payment',
      $this->term,
      now()->toDateString()
    );

    // Verify cache was cleared by checking if the key no longer exists
    $this->assertFalse(Cache::has($cacheKey));

    // If you need to assert specific cache forget calls were made,
    // you'll need to mock the cache differently in setUp()
  }

  public function test_payment_via_controller_clears_cache()
  {
    // Login as the user
    $this->actingAs($this->user);

    // Cache test data
    $cacheKey = "student_fees_{$this->student->id}";
    Cache::put($cacheKey, 'test-data', 60);

    // Ensure cache exists before payment
    $this->assertTrue(Cache::has($cacheKey));

    // Make a payment through the controller
    $response = $this->post(route('fees.pay', ['studentId' => $this->student->id]), [
      'amount_paid' => 50000,
      'payment_date' => now()->toDateString(),
      'transaction_type' => 'TEST-PAYMENT',
      'narration' => 'Test payment via controller'
    ]);

    // Response should redirect with success message
    $response->assertStatus(302);
    $response->assertSessionHas('success');

    // Cache should be cleared
    $this->assertFalse(Cache::has($cacheKey));
  }

  public function test_fee_adjustment_clears_cache()
  {
    // Login as the user
    $this->actingAs($this->user);

    // Create fee adjustments table entry
    DB::table('fee_adjustments')->insert([
      'id' => 1,
      'adjustment_type' => 'increment',
      'fee_name' => 'Test Fee',
      'amount' => 10000,
      'school_id' => $this->school->id,
      'created_at' => now(),
      'updated_at' => now()
    ]);

    // Cache test data
    $cacheKey = "student_fees_{$this->student->id}";
    Cache::put($cacheKey, 'test-data', 60);

    // Ensure cache exists before adjustment
    $this->assertTrue(Cache::has($cacheKey));

    // Apply an adjustment through the controller
    $response = $this->post(route('fees.apply-transaction'), [
      'student_id' => $this->student->id,
      'transaction_type' => 1,
      'payment_date' => now()->toDateString(),
    ]);

    // Response should redirect with success message
    $response->assertStatus(302);
    $response->assertSessionHas('success');

    // Cache should be cleared
    $this->assertFalse(Cache::has($cacheKey));
  }

  public function test_model_update_clears_cache()
  {
    // Get the fees record
    $fees = Fees::where('student_id', $this->student->id)
      ->where('term_id', $this->term->id)
      ->first();

    // Cache test data
    $cacheKey = "student_fees_{$this->student->id}";
    Cache::put($cacheKey, 'test-data', 60);

    // Ensure cache exists before update
    $this->assertTrue(Cache::has($cacheKey));

    // Update the fees record
    $fees->update([
      'amount_paid' => 25000,
      'amount_due' => 75000
    ]);

    // Cache should be cleared due to the model event listener
    $this->assertFalse(Cache::has($cacheKey));
  }

  protected function setUp(): void
  {
    parent::setUp();

    // Create a school with all required fields
    $this->school = School::factory()->create([
      'prefix' => 'TEST'
    ]);

    // Create a user (this is where password belongs)
    $this->user = User::factory()->create([
      'school_id' => $this->school->id,
      'password' => Hash::make('password')
    ]);

    // Create a term with valid future dates
    $this->term = Term::factory()->create([
      'school_id' => $this->school->id,
      'start_date' => now()->addDays(1), // Start tomorrow to avoid past date validation
      'end_date' => now()->addMonths(6),  // End in 6 months
      'is_current' => true,
    ]);

    // Create a student
    $this->student = Student::factory()->create([
      'school_id' => $this->school->id
    ]);

    // Create a fees structure
    $feesStructure = FeesStructure::factory()->create([
      'school_id' => $this->school->id,
      'term_id' => $this->term->id,
      'amount' => 100000
    ]);

    // Create initial fees record
    Fees::create([
      'school_id' => $this->school->id,
      'student_id' => $this->student->id,
      'term_id' => $this->term->id,
      'fees_structure_id' => $feesStructure->id,
      'amount_paid' => 0,
      'amount_due' => 100000,
      'expected_amount' => 100000,
      'excess_amount' => 0,
      'payment_date' => now()->toDateString()
    ]);

    // Get the fees calculation service
    $this->feesCalculationService = app(FeesCalculationService::class);
  }
}
