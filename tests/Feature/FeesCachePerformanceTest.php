<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FeesCachePerformanceTest extends TestCase
{
  use RefreshDatabase;

  protected $school;
  protected $term;
  protected $classes = [];
  protected $students = [];
  protected $adminUser;

  /**
   * Measure performance of the fees index page with caching
   */
  public function test_fees_index_page_performance()
  {
    // Login as admin
    $this->actingAs($this->adminUser);

    // Clear all caches first
    Artisan::call('cache:clear');

    // First load (should be slower as caches are not yet built)
    $startTime = microtime(true);
    $response = $this->get(route('fees.index'));
    $firstLoadTime = microtime(true) - $startTime;

    // Reset query log
    DB::flushQueryLog();
    DB::enableQueryLog();

    // Second load (should use cache and be faster)
    $startTime = microtime(true);
    $response = $this->get(route('fees.index'));
    $secondLoadTime = microtime(true) - $startTime;

    $queryCount = count(DB::getQueryLog());

    // Make a payment to one student
    $student = $this->students[0];
    $startTime = microtime(true);
    $paymentResponse = $this->post(route('fees.pay', ['studentId' => $student->id]), [
      'amount_paid' => 25000,
      'payment_date' => now()->toDateString(),
      'transaction_type' => 'TEST-PAYMENT',
      'narration' => 'Performance test payment'
    ]);
    $paymentTime = microtime(true) - $startTime;

    // Reset query log
    DB::flushQueryLog();
    DB::enableQueryLog();

    // Third load (after payment, should still be reasonably fast)
    $startTime = microtime(true);
    $response = $this->get(route('fees.index'));
    $thirdLoadTime = microtime(true) - $startTime;

    $queryCountAfterPayment = count(DB::getQueryLog());

    // Output all timings and query counts for analysis
    $this->addToAssertionCount(1); // Just to make PHPUnit happy

    echo PHP_EOL;
    echo "Performance Test Results:" . PHP_EOL;
    echo "------------------------" . PHP_EOL;
    echo "First page load (cold cache): {$firstLoadTime} seconds" . PHP_EOL;
    echo "Second page load (warm cache): {$secondLoadTime} seconds" . PHP_EOL;
    echo "Payment processing time: {$paymentTime} seconds" . PHP_EOL;
    echo "Third page load (after payment): {$thirdLoadTime} seconds" . PHP_EOL;
    echo "Query count with warm cache: {$queryCount}" . PHP_EOL;
    echo "Query count after payment: {$queryCountAfterPayment}" . PHP_EOL;

    // The second load should be significantly faster than the first load
    $this->assertLessThan($firstLoadTime, $secondLoadTime, 'Second page load (cached) should be faster than first load');

    // The third load should still be reasonably fast even after a payment
    $this->assertLessThan($firstLoadTime * 1.5, $thirdLoadTime, 'Page load after payment should still be relatively fast');
  }

  protected function setUp(): void
  {
    parent::setUp();

    // Create a school
    $this->school = School::factory()->create();

    // Create an admin user
    $this->adminUser = User::factory()->create([
      'school_id' => $this->school->id
    ]);

    // Create a term
    $this->term = Term::factory()->create([
      'school_id' => $this->school->id,
      'is_current' => true
    ]);

    // Create a few classes
    for ($i = 1; $i <= 3; $i++) {
      $this->classes[] = Classes::factory()->create([
        'school_id' => $this->school->id,
        'name' => "Class {$i}",
        'level' => $i + 3 // P4, P5, P6
      ]);
    }

    // Create fees structures for each class
    foreach ($this->classes as $class) {
      FeesStructure::factory()->create([
        'school_id' => $this->school->id,
        'term_id' => $this->term->id,
        'class_level' => $class->level,
        'amount' => 100000 + ($class->level * 10000) // Different amounts per level
      ]);
    }

    // Create 100 students across classes
    foreach ($this->classes as $class) {
      for ($i = 1; $i <= 33; $i++) { // ~33 students per class
        $student = Student::factory()->create([
          'school_id' => $this->school->id,
          'class_id' => $class->id,
        ]);

        $this->students[] = $student;

        // Create fees record
        $fees = Fees::factory()->create([
          'school_id' => $this->school->id,
          'student_id' => $student->id,
          'term_id' => $this->term->id,
          'fees_structure_id' => 1, // Just need a valid ID
          'amount_paid' => rand(0, 100000),
          'amount_due' => 100000 - rand(0, 100000),
          'expected_amount' => 100000,
          'excess_amount' => 0
        ]);

        // Create a few statement records
        for ($j = 1; $j <= 3; $j++) {
          StudentStatement::factory()->create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'term_id' => $this->term->id,
            'transaction_type' => 'credit',
            'amount' => 10000 * $j,
            'balance' => 100000 - (10000 * $j)
          ]);
        }
      }
    }
  }
}
