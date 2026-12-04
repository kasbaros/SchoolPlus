<?php

namespace Tests\Feature;

use App\Jobs\ProcessBulkFeePayments;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\fees\FeesCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BulkFeeOperationCacheTest extends TestCase
{
  use RefreshDatabase;

  protected $school;
  protected $term;
  protected $students;
  protected $user;

  public function test_bulk_payment_job_clears_cache()
  {
    // Create a CSV file with student payments
    $csvContent = "student_code,amount_paid\n";
    foreach ($this->students as $student) {
      $csvContent .= "{$student->student_code},50000\n";
    }

    $filePath = 'bulk_payments/test.csv';
    Storage::put($filePath, $csvContent);

    // Dispatch the job directly (without going through controller)
    $job = new ProcessBulkFeePayments(
      $filePath,
      now()->toDateString(),
      'Test bulk payment',
      $this->user
    );

    // Process the job
    $job->handle(app(FeesCalculationService::class));

    // The handleBatchOperation method should be called
    Cache::shouldHaveReceived('forget')->with("fees_index_totals_{$this->school->id}");

    // Each student's cache should also be cleared
    foreach ($this->students as $student) {
      Cache::shouldHaveReceived('forget')->with("student_fees_{$student->id}");
    }
  }

  public function test_bulk_payment_via_controller_dispatches_job()
  {
    // Login as the admin user
    $this->actingAs($this->user);

    // Create a CSV file
    $csvContent = "student_code,amount_paid\n";
    foreach ($this->students as $student) {
      $csvContent .= "{$student->student_code},50000\n";
    }

    $file = $this->createUploadedFile($csvContent, 'payments.csv', 'text/csv');

    // Submit the form to upload bulk payments
    $response = $this->post(route('bulk-fee-payments.store'), [
      'payment_file' => $file,
      'payment_date' => now()->toDateString(),
      'narration' => 'Test bulk payment via controller'
    ]);

    // Response should redirect with success message
    $response->assertStatus(302);
    $response->assertSessionHas('success');

    // Job should have been dispatched
    Queue::assertPushed(ProcessBulkFeePayments::class);
  }

  /**
   * Helper to create an UploadedFile for testing
   */
  protected function createUploadedFile($content, $originalName, $mimeType)
  {
    $path = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($path, $content);

    return new UploadedFile(
      $path,
      $originalName,
      $mimeType,
      null,
      true // test mode
    );
  }

  protected function setUp(): void
  {
    parent::setUp();

    // Mock queue and storage
    Queue::fake();
    Storage::fake('local');

    // Create a school
    $this->school = School::factory()->create();

    // Create admin user
    $this->user = User::factory()->create([
      'school_id' => $this->school->id
    ]);

    // Give user permission to upload bulk payments
    $this->user->givePermissionTo('can_upload_bulk_payments');

    // Create a term
    $this->term = Term::factory()->create([
      'school_id' => $this->school->id,
      'is_current' => true
    ]);

    // Create fees structure
    $feesStructure = FeesStructure::factory()->create([
      'school_id' => $this->school->id,
      'term_id' => $this->term->id,
      'amount' => 100000
    ]);

    // Create multiple students
    $this->students = Student::factory(5)->create([
      'school_id' => $this->school->id
    ])->each(function ($student) use ($feesStructure) {
      // Create fees record for each student
      Fees::factory()->create([
        'school_id' => $this->school->id,
        'student_id' => $student->id,
        'term_id' => $this->term->id,
        'fees_structure_id' => $feesStructure->id,
        'amount_paid' => 0,
        'amount_due' => 100000,
        'expected_amount' => 100000,
        'excess_amount' => 0
      ]);
    });

    // Spy on Cache facade
    Cache::spy();
  }
}
