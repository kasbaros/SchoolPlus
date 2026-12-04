<?php

namespace Tests\Feature;

use App\Jobs\AuditStudentFeesJob;
use App\Jobs\FixTermFeesBalancesJob;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeesAuditTest extends TestCase
{
  use RefreshDatabase;

  protected $student;
  protected $term;

  /** @test */
  public function it_detects_incorrect_term_fees_balance()
  {
    // Create TERM_FEES with incorrect balance
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 360000.00, // WRONG - should be 180000
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->expectsOutputToContain('incorrect_term_fees_balance')
      ->assertExitCode(0);
  }

  /** @test */
  public function it_fixes_incorrect_term_fees_balance()
  {
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 360000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    // Create a payment to test balance recalculation
    $payment = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'BULK_PAYMENT_001',
      'amount' => 50000.00,
      'balance' => 310000.00, // This should also be recalculated
      'transaction_type' => 'credit',
      'transaction_date' => now()->addDay()->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
    ])
      ->assertExitCode(0);

    $termFees->refresh();
    $payment->refresh();

    // TERM_FEES should be fixed to 180000
    $this->assertEquals(180000.00, $termFees->balance);

    // Payment balance should be recalculated: 180000 - 50000 = 130000
    $this->assertEquals(130000.00, $payment->balance);
  }

  /** @test */
  public function it_detects_orphaned_transitions()
  {
    // Create TERM_TRANSITION without TERM_FEES
    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_TRANSITION_3rd Term_2025',
      'amount' => -181000.00,
      'balance' => 361000.00,
      'transaction_type' => 'credit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->expectsOutputToContain('orphaned_transitions')
      ->assertExitCode(0);
  }

  /** @test */
  public function it_detects_duplicate_term_fees()
  {
    // Create two TERM_FEES for same term
    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 180000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 180000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->addDay()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->expectsOutputToContain('duplicate_term_fees')
      ->assertExitCode(0);
  }

  /** @test */
  public function it_detects_negative_balances()
  {
    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => -180000.00, // Negative - should never happen
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->expectsOutputToContain('negative_balances')
      ->assertExitCode(0);
  }

  /** @test */
  public function it_only_processes_current_term_by_default()
  {
    // Create old term
    $oldTerm = Term::factory()->create([
      'school_id' => $this->term->school_id,
      'is_current' => 0,
      'start_date' => now()->subYear(),
      'end_date' => now()->subMonths(6),
    ]);

    // Create incorrect TERM_FEES in old term
    $oldTermFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $oldTerm->id,
      'reference' => 'TERM_FEES_2nd Term_2024',
      'amount' => 150000.00,
      'balance' => 300000.00, // WRONG
      'transaction_type' => 'debit',
      'transaction_date' => now()->subMonths(8)->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
    ])
      ->assertExitCode(0);

    $oldTermFees->refresh();

    // Should NOT be fixed (still wrong) because it's not current term
    $this->assertEquals(300000.00, $oldTermFees->balance);
  }

  /** @test */
  public function it_processes_all_terms_with_flag()
  {
    // Create old term
    $oldTerm = Term::factory()->create([
      'school_id' => $this->term->school_id,
      'is_current' => 0,
      'start_date' => now()->subYear(),
      'end_date' => now()->subMonths(6),
    ]);

    // Create incorrect TERM_FEES in old term
    $oldTermFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $oldTerm->id,
      'reference' => 'TERM_FEES_2nd Term_2024',
      'amount' => 150000.00,
      'balance' => 300000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->subMonths(8)->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
      '--all-terms' => true,
    ])
      ->assertExitCode(0);

    $oldTermFees->refresh();

    // Should be fixed now because we used --all-terms flag
    $this->assertEquals(150000.00, $oldTermFees->balance);
  }

  /** @test */
  public function fix_job_can_be_dispatched()
  {
    Queue::fake();

    FixTermFeesBalancesJob::dispatch(
      schoolId: $this->term->school_id,
      studentId: null,
      termId: null,
      currentTermOnly: true,
      isDryRun: false
    );

    Queue::assertPushed(FixTermFeesBalancesJob::class);
  }

  /** @test */
  public function audit_job_can_be_dispatched()
  {
    Queue::fake();

    AuditStudentFeesJob::dispatch(
      schoolId: $this->term->school_id,
      studentId: null,
      termId: null,
      currentTermOnly: true,
      autoFix: false,
      notifyUserId: 1
    );

    Queue::assertPushed(AuditStudentFeesJob::class);
  }

  /** @test */
  public function it_handles_complex_statement_sequence()
  {
    // Create a complex but correct sequence
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 180000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $termTransition = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_TRANSITION_3rd Term_2025',
      'amount' => -181000.00,
      'balance' => -1000.00,
      'transaction_type' => 'credit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $payment1 = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'BULK_PAYMENT_001',
      'amount' => 50000.00,
      'balance' => -51000.00,
      'transaction_type' => 'credit',
      'transaction_date' => now()->addDay()->format('Y-m-d'),
    ]);

    $payment2 = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'BULK_PAYMENT_002',
      'amount' => 100000.00,
      'balance' => -151000.00,
      'transaction_type' => 'credit',
      'transaction_date' => now()->addDays(2)->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->assertExitCode(0);

    // All should be correct, no issues expected
    $this->assertEquals(180000.00, $termFees->balance);
    $this->assertEquals(-1000.00, $termTransition->balance);
    $this->assertEquals(-51000.00, $payment1->balance);
    $this->assertEquals(-151000.00, $payment2->balance);
  }

  /** @test */
  public function it_detects_balance_sequence_break()
  {
    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 180000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    // Payment with wrong balance calculation
    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'BULK_PAYMENT_001',
      'amount' => 50000.00,
      'balance' => 100000.00, // WRONG - should be 130000
      'transaction_type' => 'credit',
      'transaction_date' => now()->addDay()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->expectsOutputToContain('balance_sequence_breaks')
      ->assertExitCode(0);
  }

  /** @test */
  public function it_exports_audit_results()
  {
    Storage::fake('local');

    StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 360000.00, // Wrong
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
      '--export' => 'json',
    ])
      ->assertExitCode(0);

    // Check that file was created
    Storage::disk('local')->assertExists('audits/audit_results_' . now()->format('Y-m-d_His') . '.json');
  }

  /** @test */
  public function it_handles_empty_statement_list()
  {
    $emptyStudent = Student::factory()->create([
      'school_id' => $this->term->school_id,
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $emptyStudent->id,
      '--current-term-only' => true,
    ])
      ->assertExitCode(0);
  }

  /** @test */
  public function it_processes_specific_school_only()
  {
    $otherSchoolTerm = Term::factory()->create(['is_current' => 1]);
    $otherStudent = Student::factory()->create([
      'school_id' => $otherSchoolTerm->school_id,
    ]);

    // Create wrong balance in other school
    $otherTermFees = StudentStatement::create([
      'student_id' => $otherStudent->id,
      'school_id' => $otherSchoolTerm->school_id,
      'term_id' => $otherSchoolTerm->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 100000.00,
      'balance' => 200000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    // Fix only our school
    $this->artisan('fees:fix-term-balances', [
      '--school_id' => $this->term->school_id,
    ])
      ->assertExitCode(0);

    $otherTermFees->refresh();

    // Should NOT be fixed (different school)
    $this->assertEquals(200000.00, $otherTermFees->balance);
  }

  /** @test */
  public function it_fixes_single_student_term_fees_balance()
  {
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 360000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
    ])
      ->assertExitCode(0);

    $termFees->refresh();
    $this->assertEquals(180000.00, $termFees->balance);
  }

  /** @test */
  public function it_does_not_fix_in_dry_run_mode()
  {
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 360000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
      '--dry-run' => true,
    ])
      ->assertExitCode(0);

    $termFees->refresh();
    $this->assertEquals(360000.00, $termFees->balance); // Should still be wrong in dry run mode
  }

  /** @test */
  public function it_fixes_term_transition_balance()
  {
    // Create TERM_FEES
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 180000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    // Create TERM_TRANSITION with incorrect balance
    $termTransition = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_TRANSITION_3rd Term_2025',
      'amount' => -181000.00,
      'balance' => 360000.00, // WRONG
      'transaction_type' => 'credit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
    ])
      ->assertExitCode(0);

    $termTransition->refresh();
    // Should be: 180000 + (-181000) = -1000
    $this->assertEquals(-1000.00, $termTransition->balance);
  }

  /** @test */
  public function it_recalculates_subsequent_balances()
  {
    // Create TERM_FEES with wrong balance
    $termFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 360000.00, // WRONG
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    // Create subsequent payment with balance based on wrong TERM_FEES
    $payment = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'BULK_PAYMENT_123',
      'amount' => 50000.00,
      'balance' => 310000.00, // Based on wrong TERM_FEES (360000 - 50000)
      'transaction_type' => 'credit',
      'transaction_date' => now()->addDay()->format('Y-m-d'),
    ]);

    $this->artisan('fees:fix-term-balances', [
      '--student_id' => $this->student->id,
    ])
      ->assertExitCode(0);

    $termFees->refresh();
    $payment->refresh();

    // TERM_FEES should be fixed
    $this->assertEquals(180000.00, $termFees->balance);

    // Payment balance should be recalculated: 180000 - 50000 = 130000
    $this->assertEquals(130000.00, $payment->balance);
  }

  /** @test */
  public function it_detects_missing_initial_records()
  {
    // Create a payment as first record (should not be first)
    $payment = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $this->term->id,
      'reference' => 'BULK_PAYMENT_001',
      'amount' => 50000.00,
      'balance' => 50000.00,
      'transaction_type' => 'credit',
      'transaction_date' => now()->subDays(10)->format('Y-m-d'), // Earlier date
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
      '--current-term-only' => true,
    ])
      ->expectsOutputToContain('missing_initial_records')
      ->assertExitCode(0);
  }

  /** @test */
  public function it_detects_cross_term_inconsistencies()
  {
    // Create previous term
    $previousTerm = Term::factory()->create([
      'school_id' => $this->term->school_id,
      'is_current' => 0,
      'start_date' => now()->subMonths(6),
      'end_date' => now()->subMonths(3),
    ]);

    // Create current term
    $currentTerm = $this->term;

    // Create statements for previous term ending with balance 5000
    $previousTermFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $previousTerm->id,
      'reference' => 'TERM_FEES_2nd Term_2024',
      'amount' => 150000.00,
      'balance' => 150000.00,
      'transaction_type' => 'debit',
      'transaction_date' => now()->subMonths(5)->format('Y-m-d'),
    ]);

    $previousPayment = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $previousTerm->id,
      'reference' => 'BULK_PAYMENT_PREV',
      'amount' => 145000.00,
      'balance' => 5000.00, // Ending balance
      'transaction_type' => 'credit',
      'transaction_date' => now()->subMonths(4)->format('Y-m-d'),
    ]);

    // Create current term with wrong opening balance
    $currentTermFees = StudentStatement::create([
      'student_id' => $this->student->id,
      'school_id' => $this->term->school_id,
      'term_id' => $currentTerm->id,
      'reference' => 'TERM_FEES_3rd Term_2025',
      'amount' => 180000.00,
      'balance' => 250000.00, // Should be 180000 + 5000 = 185000
      'transaction_type' => 'debit',
      'transaction_date' => now()->format('Y-m-d'),
    ]);

    $this->artisan('fees:audit', [
      '--student_id' => $this->student->id,
    ]) // Don't use current-term-only to check cross-term
    ->expectsOutputToContain('cross_term_inconsistencies')
      ->assertExitCode(0);
  }

  protected function setUp(): void
  {
    parent::setUp();

    // Disable Term validation for test data creation
    Term::$skipValidation = true;

    // Create test data
    $this->term = Term::factory()->create([
      'is_current' => 1,
      'start_date' => now()->subMonths(3),
      'end_date' => now()->addMonths(3),
    ]);

    $this->student = Student::factory()->create([
      'school_id' => $this->term->school_id,
    ]);
  }
}
