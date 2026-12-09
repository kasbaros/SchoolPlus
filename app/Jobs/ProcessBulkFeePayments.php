<?php
//
//namespace App\Jobs;
//
//use App\Models\Student;
//use App\Models\User;
//use App\Notifications\BulkPaymentProcessCompleted;
//use App\Services\fees\FeesCacheService;
//use App\Services\fees\FeesCalculationService;
//use Exception;
//use Illuminate\Bus\Queueable;
//use Illuminate\Contracts\Queue\ShouldQueue;
//use Illuminate\Foundation\Bus\Dispatchable;
//use Illuminate\Queue\InteractsWithQueue;
//use Illuminate\Queue\SerializesModels;
//use Illuminate\Support\Facades\Log;
//
//class ProcessBulkFeePayments implements ShouldQueue
//{
//  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
//
//  protected string $fileContent;
//  protected string $paymentDate;
//  protected string $narration;
//  protected User $user;
//
//
//  public function __construct(string $fileContent, string $paymentDate, string $narration, User $user)
//  {
//    $this->fileContent = $fileContent;
//    $this->paymentDate = $paymentDate;
//    $this->narration = $narration;
//    $this->user = $user;
//  }
//
//
//  public function handle(FeesCalculationService $feesCalculationService): void
//  {
//    $successCount = 0;
//    $failedRows = [];
//    $totalRows = 0;
//    $affectedStudentsIds = [];
//
//    try {
//      // Process CSV content from memory
//      $lines = str_getcsv($this->fileContent, "\n");
//
//      if (empty($lines)) {
//        throw new Exception('CSV file is empty or invalid.');
//      }
//
//      $header = str_getcsv($lines[0]);
//      if (empty($header)) {
//        throw new Exception('CSV file is empty or invalid.');
//      }
//
//      $studentCodeIndex = array_search('student_code', $header);
//      $amountPaidIndex = array_search('amount_paid', $header);
//
//      if ($studentCodeIndex === false) {
//        throw new Exception('CSV file must have "student_code" column.');
//      }
//      if ($amountPaidIndex === false) {
//        throw new Exception('CSV file must have "amount_paid" column.');
//      }
//
//      $rowNumber = 1;
//      $linesCount = count($lines);
//      for ($i = 1; $i < $linesCount; $i++) {
//        $row = str_getcsv($lines[$i]);
//        $totalRows++;
//        $rowNumber++;
//
//        if (count($row) <= max($studentCodeIndex, $amountPaidIndex)) {
//          $failedRows[] = ['row' => $rowNumber, 'student_code' => 'N/A', 'error' => 'Row has insufficient columns'];
//          continue;
//        }
//
//        $studentCode = trim($row[$studentCodeIndex]);
//        $amountPaid = filter_var(trim($row[$amountPaidIndex]), FILTER_VALIDATE_FLOAT);
//
//        if (empty($studentCode) || $amountPaid === false || $amountPaid <= 0) {
//          $failedRows[] = ['row' => $rowNumber, 'student_code' => $studentCode, 'error' => 'Invalid student code or amount.'];
//          continue;
//        }
//
//        try {
//          $student = Student::where('student_code', $studentCode)
//            ->where('school_id', $this->user->school_id)
//            ->first();
//
//          if (!$student) {
//            throw new Exception("Student with code '{$studentCode}' not found in your school.");
//          }
//
//          $affectedStudentsIds[] = $student->id;
//
//          $reference = 'BULK_PAYMENT_' . now()->timestamp . '_' . $rowNumber;
//
//          $feesCalculationService->processPayment(
//            $student,
//            $amountPaid,
//            $reference,
//            $this->narration,
//            null,
//            $this->paymentDate
//          );
//
//          $successCount++;
//
//        } catch (Exception $e) {
//          $failedRows[] = ['row' => $rowNumber, 'student_code' => $studentCode, 'error' => $e->getMessage()];
//          Log::error("Bulk payment processing failed for row {$rowNumber}", [
//            'student_code' => $studentCode,
//            'error' => $e->getMessage()
//          ]);
//        }
//      }
//
//      // Fixed variable name
//      if (!empty($affectedStudentsIds)) {
//        app(FeesCacheService::class)->handleBatchOperation(
//          $this->user->school_id,
//          array_unique($affectedStudentsIds)
//        );
//      }
//
//    } catch (Exception $e) {
//      Log::error('A critical error occurred during bulk payment processing.', ['error' => $e->getMessage()]);
//      $this->user->notify(new BulkPaymentProcessCompleted(0, $totalRows, [], 'A critical error occurred: ' . $e->getMessage()));
//      return;
//    }
//
//    $this->user->notify(new BulkPaymentProcessCompleted($successCount, $totalRows, $failedRows));
//  }
//}


namespace App\Jobs;

use App\Models\Student;
use App\Models\User;
use App\Notifications\BulkPaymentProcessCompleted;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessBulkFeePayments implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  protected string $fileContent;
  protected string $paymentDate;
  protected string $narration;
  protected User $user;

  public function __construct(string $fileContent, string $paymentDate, string $narration, User $user)
  {
    $this->fileContent = $fileContent;
    $this->paymentDate = $paymentDate;
    $this->narration = $narration;
    $this->user = $user;
  }

  public function handle(FeesCalculationService $feesCalculationService): void
  {
    $successCount = 0;
    $failedRows = [];
    $totalRows = 0;
    $affectedStudentsIds = [];

    try {
      // Process CSV content from memory
      $lines = str_getcsv($this->fileContent, "\n");

      if (empty($lines)) {
        throw new Exception('CSV file is empty or invalid.');
      }

      $header = str_getcsv($lines[0]);
      if (empty($header)) {
        throw new Exception('CSV file is empty or invalid.');
      }

      $studentCodeIndex = array_search('student_code', $header);
      $amountPaidIndex = array_search('amount_paid', $header);

      if ($studentCodeIndex === false) {
        throw new Exception('CSV file must have "student_code" column.');
      }
      if ($amountPaidIndex === false) {
        throw new Exception('CSV file must have "amount_paid" column.');
      }

      $rowNumber = 1;
      $linesCount = count($lines);
      for ($i = 1; $i < $linesCount; $i++) {
        $row = str_getcsv($lines[$i]);
        $totalRows++;
        $rowNumber++;

        if (count($row) <= max($studentCodeIndex, $amountPaidIndex)) {
          $failedRows[] = ['row' => $rowNumber, 'student_code' => 'N/A', 'error' => 'Row has insufficient columns'];
          continue;
        }

        $studentCode = trim($row[$studentCodeIndex]);
        $amountPaid = filter_var(trim($row[$amountPaidIndex]), FILTER_VALIDATE_FLOAT);

        if (empty($studentCode) || $amountPaid === false || $amountPaid <= 0) {
          $failedRows[] = ['row' => $rowNumber, 'student_code' => $studentCode, 'error' => 'Invalid student code or amount.'];
          continue;
        }

        try {
          // Check if the code matches the student code format
          $isStudentCodeFormat = $this->isStudentCodeFormat($studentCode);
          $searchCodes = [$studentCode];

          // If it matches student code format, add padding variations
          if ($isStudentCodeFormat) {
            $searchCodes = $this->getStandardizedStudentCodes($studentCode);
          }

          // Search both student_code and legacy_code fields
          $student = Student::where(function ($query) use ($searchCodes, $studentCode) {
            $query->whereIn('student_code', $searchCodes)
              ->orWhere('legacy_code', $studentCode);
          })
            ->where('school_id', $this->user->school_id)
            ->first();

          if (!$student) {
            throw new Exception("Student with code '{$studentCode}' not found in your school.");
          }

          $affectedStudentsIds[] = $student->id;

          $reference = 'BULK_PAYMENT_' . now()->timestamp . '_' . $rowNumber;

          $feesCalculationService->processPayment(
            $student,
            $amountPaid,
            $reference,
            $this->narration,
            null,
            $this->paymentDate,
            ['channel' => 'bulk', 'method' => 'bulk', 'received_by' => $this->user]
          );

          $successCount++;

        } catch (Exception $e) {
          $failedRows[] = ['row' => $rowNumber, 'student_code' => $studentCode, 'error' => $e->getMessage()];
          Log::error("Bulk payment processing failed for row {$rowNumber}", [
            'student_code' => $studentCode,
            'search_codes' => $searchCodes,
            'error' => $e->getMessage()
          ]);
        }
      }

      // Update cache for affected students
      if (!empty($affectedStudentsIds)) {
        app(FeesCacheService::class)->handleBatchOperation(
          $this->user->school_id,
          array_unique($affectedStudentsIds)
        );
      }

    } catch (Exception $e) {
      Log::error('A critical error occurred during bulk payment processing.', ['error' => $e->getMessage()]);
      $this->user->notify(new BulkPaymentProcessCompleted(0, $totalRows, [], 'A critical error occurred: ' . $e->getMessage()));
      return;
    }

    $this->user->notify(new BulkPaymentProcessCompleted($successCount, $totalRows, $failedRows));
  }

  /**
   * Check if the provided code matches the student code format
   * Pattern: Letters, optional hyphens, digits (e.g., A12345, BG-05-08889)
   */
  private function isStudentCodeFormat(string $code): bool
  {
    return preg_match('/^[A-Za-z]+(-[A-Za-z0-9]+)*\d+$/', $code) === 1;
  }

  /**
   * Generate standardized variations for student codes
   * Adds padding variations (4 and 5 digits) to catch different formats
   */
  private function getStandardizedStudentCodes(string $code): array
  {
    preg_match('/^([A-Za-z]+(?:-[A-Za-z0-9]+)*)(\d+)$/', $code, $matches);

    if (count($matches) < 3) {
      return [$code];
    }

    $prefix = strtoupper($matches[1]); // Normalize prefix (e.g., BG-05)
    $numericPart = $matches[2];

    $possibleCodes = [
      $code, // Original
      $prefix . $numericPart, // Uppercase prefix
      $prefix . str_pad($numericPart, 4, '0', STR_PAD_LEFT), // 4-digit padding
      $prefix . str_pad($numericPart, 5, '0', STR_PAD_LEFT), // 5-digit padding
    ];

    return array_unique($possibleCodes);
  }
}
