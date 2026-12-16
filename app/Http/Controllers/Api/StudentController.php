<?php

namespace App\Http\Controllers\Api;

use App\Events\FeePaymentReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolSearchRequest;
use App\Models\Fees;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentStatement;
use App\Models\Term;
use App\Services\fees\FeesCacheService;
use App\Services\fees\FeesCalculationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use JsonException;

class StudentController extends Controller
{
  /**
   * Cache TTL for school searches (5 minutes)
   */
  private const SCHOOL_CACHE_TTL = 300;
  /**
   * Default limit for school search results
   */
  private const SCHOOL_SEARCH_LIMIT = 10;
  /**
   * Maximum limit for school search results
   */
  private const SCHOOL_SEARCH_MAX_LIMIT = 50;
  protected FeesCalculationService $feesCalculationService;
  private $classLevelMap = [
    1 => 'Baby', 2 => 'Middle', 3 => 'Top',
    4 => 'P1', 5 => 'P2', 6 => 'P3', 7 => 'P4', 8 => 'P5', 9 => 'P6', 10 => 'P7',
    11 => 'S1', 12 => 'S2', 13 => 'S3', 14 => 'S4', 15 => 'S5', 16 => 'S6',
    17 => 'First Year', 18 => 'Second Year', 19 => 'Third Year', 20 => 'Fourth Year'
  ];

  public function __construct(FeesCalculationService $feesCalculationService)
  {
    $this->feesCalculationService = $feesCalculationService;
  }

  /**
   * Show student(s) by code
   * Returns single student if unique match, or multiple students if collision exists
   */
  public function show($code): JsonResponse
  {
    $matches = $this->findAllStudentsByCode($code);

    if ($matches->isEmpty()) {
      return response()->json([
        'message' => 'Student not found',
        'search_code' => $code
      ], 404);
    }

    // Multiple matches - return all for user selection
    if ($matches->count() > 1) {
      Log::warning("Multiple students found for code", [
        'search_code' => $code,
        'count' => $matches->count()
      ]);

      $students = $matches->map(function ($match) {
        $response = $this->formatStudentResponse($match['student'], $match);
        $this->addFeesInfo($response, $match['student']);
        return $response;
      })->values();

      return response()->json([
        'message' => 'Multiple students found. Please select one.',
        'multiple_matches' => true,
        'count' => $matches->count(),
        'search_code' => $code,
        'students' => $students
      ], 300); // 300 Multiple Choices status
    }

    // Single match - return detailed info
    $match = $matches->first();
    $student = $match['student'];

    $response = $this->formatStudentResponse($student, $match);
    $this->addFeesInfo($response, $student);

    Log::info("Single student found", [
      'search_code' => $code,
      'student_id' => $student->id,
      'matched_via' => $match['matched_via']
    ]);

    return response()->json($response, 200);
  }

  /**
   * Find all students matching the given code
   * Returns collection of matches with metadata about where they matched
   */
  private function findAllStudentsByCode(string $code)
  {
    $isStudentCodeFormat = $this->isStudentCodeFormat($code);
    $allMatches = collect();

    // Search in student_code (exact match)
    $exactMatches = Student::where('student_code', $code)
      ->with(['school', 'class'])
      ->get()
      ->map(function ($student) use ($code) {
        return [
          'student' => $student,
          'matched_via' => 'student_code',
          'matched_value' => $code,
          'is_exact_match' => true
        ];
      });

    $allMatches = $allMatches->concat($exactMatches);

    // Search in student_code (padded variations)
    if ($isStudentCodeFormat) {
      $paddedCodes = $this->getPaddedVariations($code);

      if (!empty($paddedCodes)) {
        $paddedMatches = Student::whereIn('student_code', $paddedCodes)
          ->with(['school', 'class'])
          ->get()
          ->map(function ($student) {
            return [
              'student' => $student,
              'matched_via' => 'student_code',
              'matched_value' => $student->student_code,
              'is_exact_match' => false
            ];
          });

        $allMatches = $allMatches->concat($paddedMatches);
      }
    }

    // Search in legacy_code
    $legacyMatches = Student::where('legacy_code', $code)
      ->with(['school', 'class'])
      ->get()
      ->map(function ($student) use ($code) {
        return [
          'student' => $student,
          'matched_via' => 'legacy_code',
          'matched_value' => $code,
          'is_exact_match' => true
        ];
      });

    $allMatches = $allMatches->concat($legacyMatches);

    // Remove duplicates (same student found via different methods)
    $uniqueMatches = $allMatches->unique(function ($item) {
      return $item['student']->id;
    });

    Log::info("Student search completed", [
      'search_code' => $code,
      'total_matches' => $uniqueMatches->count(),
      'matches' => $uniqueMatches->map(function ($item) {
        return [
          'student_id' => $item['student']->id,
          'student_code' => $item['student']->student_code,
          'legacy_code' => $item['student']->legacy_code,
          'matched_via' => $item['matched_via']
        ];
      })->toArray()
    ]);

    return $uniqueMatches;
  }

  /**
   * Check if the provided code matches student code format
   */
  private function isStudentCodeFormat(string $code): bool
  {
    return preg_match('/^[A-Za-z]+\d+$/', $code) === 1;
  }

  /**
   * Generate padded variations (exclude the original)
   */
  private function getPaddedVariations(string $code): array
  {
    preg_match('/([A-Za-z]+)(\d+)/', $code, $matches);

    if (count($matches) < 3) {
      return [];
    }

    $prefix = strtoupper($matches[1]);
    $numericPart = $matches[2];

    $variations = [
      $prefix . str_pad($numericPart, 4, '0', STR_PAD_LEFT),
      $prefix . str_pad($numericPart, 5, '0', STR_PAD_LEFT),
    ];

    $originalNormalized = strtoupper($code);
    $variations = array_filter($variations, function ($v) use ($originalNormalized) {
      return $v !== $originalNormalized;
    });

    return array_unique($variations);
  }

  /**
   * Format student data for response
   */
  private function formatStudentResponse($student, $matchInfo = null): array
  {
    $class = $student->class;
    $school = $student->school;

    $classLevelNum = $class ? $class->level : null;
    $classLevelName = $classLevelNum ? ($this->classLevelMap[$classLevelNum] ?? 'Unknown') : 'Unknown';

    $response = [
      'school_id' => $school->id,
      'student_id' => $student->id,
      'name' => trim("{$student->first_name} {$student->surname} {$student->other_names}"),
      'first_name' => $student->first_name,
      'surname' => $student->surname,
      'other_names' => $student->other_names,
      'student_code' => $student->student_code,
      'legacy_code' => $student->legacy_code,
      'class' => $classLevelName,
      'class_name' => $class ? $class->name : 'Unknown',
      'school_name' => $school ? $school->name : 'Unknown',
      'msacco_number' => $school ? $school->msacco_number : null,
    ];

    // Add match metadata if provided
    if ($matchInfo) {
      $response['match_info'] = [
        'matched_via' => $matchInfo['matched_via'],
        'matched_value' => $matchInfo['matched_value'],
        'is_exact_match' => $matchInfo['is_exact_match']
      ];
    }

    return $response;
  }

  /**
   * Add fees information to student response
   * FIXED: Now properly handles cases where no current term exists
   * or when we need the true cumulative balance from statements
   */
//  private function addFeesInfo(array &$response, Student $student): void
//  {
//    try {
//      $school = $student->school;
//
//      if (!$school) {
//        throw new Exception('School not found for this student');
//      }
//
//      $currentTerm = $school->terms()->where('is_current', 1)->first();
//
//      // Get the TRUE cumulative balance from the latest statement
//      // This is the source of truth, not the calculated term fees
//      $latestStatement = StudentStatement::where('student_id', $student->id)
//        ->where('school_id', $school->id)
//        ->orderBy('transaction_date', 'desc')
//        ->orderBy('id', 'desc')
//        ->first();
//
//      $cumulativeBalance = $latestStatement ? $latestStatement->balance : 0.0;
//
//      // Get total paid across ALL terms
//      $totalPaid = StudentStatement::where('student_id', $student->id)
//        ->where('school_id', $school->id)
//        ->where('transaction_type', 'credit')
//        ->where('reference', 'not like', '%_EXCESS')
//        ->sum('amount');
//
//      // Get total billed (all debits)
//      $totalBilled = StudentStatement::where('student_id', $student->id)
//        ->where('school_id', $school->id)
//        ->where('transaction_type', 'debit')
//        ->sum('amount');
//
//      // Calculate excess: if balance is negative or if paid > billed
//      $excessAmount = 0.0;
//      if ($cumulativeBalance < 0) {
//        $excessAmount = abs($cumulativeBalance);
//        $cumulativeBalance = 0.0;
//      } else if ($totalPaid > $totalBilled) {
//        $potentialExcess = $totalPaid - $totalBilled - $cumulativeBalance;
//        if ($potentialExcess > 0) {
//          $excessAmount = $potentialExcess;
//        }
//      }
//
//      // If there's a current term, get term-specific details
//      if ($currentTerm) {
//        $feesCalculation = $this->feesCalculationService->calculateTermFees($student, $currentTerm);
//
//        $response['fees_info'] = [
//          'current_amount_due' => $cumulativeBalance, // Use actual balance, not term calculation
//          'total_amount_due' => $totalBilled,
//          'excess_amount' => $excessAmount,
//          'total_paid' => $totalPaid,
//          'term_info' => [
//            'name' => $currentTerm->name,
//            'year' => $currentTerm->year,
//          ],
//          'term_specific_fees' => $feesCalculation['term_specific_fees'] ?? 0,
//          'carried_forward' => $feesCalculation['carried_forward'] ?? 0,
//        ];
//      } else {
//        // No current term - return cumulative data only
//        $response['fees_info'] = [
//          'current_amount_due' => $cumulativeBalance,
//          'total_amount_due' => $totalBilled,
//          'excess_amount' => $excessAmount,
//          'total_paid' => $totalPaid,
//          'term_info' => [
//            'name' => null,
//            'year' => null,
//          ],
//          'note' => 'No active term set for this school. Showing cumulative balances.'
//        ];
//
//        Log::warning('No active term found - returning cumulative balances', [
//          'student_id' => $student->id,
//          'school_id' => $school->id
//        ]);
//      }
//
//      // Get latest payment
//      $latestPayment = StudentStatement::where('student_id', $student->id)
//        ->where('school_id', $school->id)
//        ->where('transaction_type', 'credit')
//        ->where('reference', 'not like', '%_EXCESS')
//        ->orderBy('transaction_date', 'desc')
//        ->first();
//
//      if ($latestPayment) {
//        $response['fees_info']['latest_payment'] = [
//          'amount' => $latestPayment->amount,
//          'date' => $latestPayment->transaction_date,
//          'reference' => $latestPayment->reference
//        ];
//      }
//
//      // Add status indicator
//      if ($cumulativeBalance > 0) {
//        $response['fees_info']['status'] = 'outstanding';
//      } else if ($excessAmount > 0) {
//        $response['fees_info']['status'] = 'overpaid';
//      } else {
//        $response['fees_info']['status'] = 'fully_paid';
//      }
//
//    } catch (Exception $e) {
//      Log::warning("Error fetching fees information for student {$student->id}: " . $e->getMessage(), [
//        'trace' => $e->getTraceAsString()
//      ]);
//      $response['fees_info_error'] = 'Unable to fetch complete fees information';
//      $response['fees_info_error_details'] = $e->getMessage();
//    }
//  }


  private function addFeesInfo(array &$response, Student $student): void
  {
    try {
      $school = $student->school;

      if (!$school) {
        throw new Exception('School not found for this student');
      }

      $currentTerm = $school->terms()->where('is_current', 1)->first();

      // CRITICAL: Ensure balances are correct first (same as statements page does on load)
      if ($currentTerm) {
        $this->ensureBalancesAreCorrect($student->id, $currentTerm);
      }

      // Calculate summary using the EXACT same method as statements page
      // This reads directly from student_statements table (source of truth)
      $summaryCalculations = $this->calculateSummaryFromStatements($student->id, $currentTerm);

      $totalBilled = $summaryCalculations['total_billed'];
      $totalPaid = $summaryCalculations['total_paid'];
      $currentBalance = $summaryCalculations['current_balance'];

      // Determine status based on actual balance
      $status = 'fully_paid';
      $excessAmount = 0.0;
      $amountDue = 0.0;

      if ($currentBalance < 0) {
        $status = 'overpaid';
        $excessAmount = abs($currentBalance);
        $amountDue = 0.0;
      } else if ($currentBalance > 0) {
        $status = 'outstanding';
        $excessAmount = 0.0;
        $amountDue = $currentBalance;
      }

      // Build fees info response (matches statements page structure)
      $response['fees_info'] = [
        'current_amount_due' => $amountDue,
        'excess_amount' => $excessAmount,
        'total_amount_billed' => $totalBilled,
        'total_paid' => $totalPaid,
        'status' => $status,
        'current_balance' => $currentBalance, // The actual balance from statements
      ];

      // Add term info if available
      if ($currentTerm) {
        $response['fees_info']['term_info'] = [
          'name' => $currentTerm->name,
          'year' => $currentTerm->year,
        ];
      } else {
        $response['fees_info']['term_info'] = [
          'name' => null,
          'year' => null,
        ];
        $response['fees_info']['note'] = 'No active term set for this school. Showing cumulative balances.';
      }

      // Get latest payment
      $latestPayment = StudentStatement::where('student_id', $student->id)
        ->where('school_id', $school->id)
        ->where('transaction_type', 'credit')
        ->where('reference', 'not like', '%_EXCESS')
        ->where('reference', 'not like', '%EXCESS_APPLICATION%')
        ->orderBy('transaction_date', 'desc')
        ->first();

      if ($latestPayment) {
        // An overpayment is stored as <REF> plus <REF>_EXCESS; report what was actually paid.
        $splitExcess = (float) StudentStatement::where('student_id', $student->id)
          ->where('school_id', $school->id)
          ->where('transaction_type', 'credit')
          ->where('reference', $latestPayment->reference . '_EXCESS')
          ->sum('amount');

        $response['fees_info']['latest_payment'] = [
          'amount' => (float) $latestPayment->amount + $splitExcess,
          'date' => $latestPayment->transaction_date,
          'reference' => $latestPayment->reference
        ];
      }

    } catch (Exception $e) {
      Log::warning("Error fetching fees information for student {$student->id}: " . $e->getMessage(), [
        'trace' => $e->getTraceAsString()
      ]);
      $response['fees_info_error'] = 'Unable to fetch complete fees information';
      $response['fees_info_error_details'] = $e->getMessage();
    }
  }

  /**
   * Ensure balances are correct by recalculating from the beginning chronologically
   * COPIED FROM StudentStatementController - ensures data integrity before returning to API
   */
  private function ensureBalancesAreCorrect(int $studentId, Term $currentTerm): void
  {
    try {
      // Get ALL statements for this term, ordered STRICTLY by date then by ID
      $statements = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $currentTerm->id)
        ->orderBy('transaction_date', 'asc')
        ->orderBy('id', 'asc')
        ->get();

      if ($statements->isEmpty()) {
        return;
      }

      // Recalculate running balance from scratch in chronological order
      $runningBalance = 0.0;
      $needsUpdate = false;
      $updatedStatements = [];

      foreach ($statements as $statement) {
        // Calculate running balance based on transaction type
        if ($statement->transaction_type === 'debit') {
          $runningBalance += (float)$statement->amount;
        } else {
          $runningBalance -= (float)$statement->amount;
        }

        // Ensure balance is never negative
        $expectedBalance = max($runningBalance, 0);

        // Only update if balance is wrong (with floating point tolerance)
        if (abs((float)$statement->balance - $expectedBalance) > 0.01) {
          $oldBalance = $statement->balance;
          $statement->balance = $expectedBalance;
          $statement->save();
          $needsUpdate = true;

          $updatedStatements[] = [
            'id' => $statement->id,
            'reference' => $statement->reference,
            'transaction_date' => $statement->transaction_date,
            'old_balance' => $oldBalance,
            'new_balance' => $expectedBalance,
          ];
        }
      }

      if ($needsUpdate) {
        Log::info('Auto-corrected statement balances in API', [
          'student_id' => $studentId,
          'term_id' => $currentTerm->id,
          'final_balance' => $runningBalance,
          'statements_updated' => count($updatedStatements),
          'details' => $updatedStatements,
        ]);

        // Update Fees record with correct balance
        $this->updateFeesRecordBalance($studentId, $currentTerm->id, max($runningBalance, 0));

        // Clear cache for this student
        app(FeesCacheService::class)->handleBatchOperation($currentTerm->school_id, [$studentId]);
      }
    } catch (Exception $e) {
      Log::error('Failed to ensure balances are correct in API', [
        'student_id' => $studentId,
        'term_id' => $currentTerm->id,
        'error' => $e->getMessage()
      ]);
      // Don't throw - just log and continue
    }
  }

  /**
   * Update the Fees record with the correct balance
   * COPIED FROM StudentStatementController
   */
  private function updateFeesRecordBalance(int $studentId, int $termId, float $balance): void
  {
    $fees = Fees::where('student_id', $studentId)
      ->where('term_id', $termId)
      ->first();

    if ($fees) {
      // Calculate total debits for expected_amount
      $totalDebits = StudentStatement::where('student_id', $studentId)
        ->where('term_id', $termId)
        ->where('transaction_type', 'debit')
        ->sum('amount');

      $fees->update([
        'amount_due' => $balance,
        'expected_amount' => $totalDebits,
      ]);
    }
  }

  /**
   * Calculate summary totals directly from student statements (source of truth)
   * COPIED FROM StudentStatementController - this is what makes balances match
   */
  private function calculateSummaryFromStatements(int $studentId, ?Term $currentTerm): array
  {
    if (!$currentTerm) {
      // No term - return overall balances
      $latestOverall = StudentStatement::where('student_id', $studentId)
        ->orderBy('transaction_date', 'desc')
        ->orderBy('id', 'desc')
        ->first();

      $currentBalance = $latestOverall ? $latestOverall->balance : 0;

      $totalBilled = StudentStatement::where('student_id', $studentId)
        ->where('transaction_type', 'debit')
        ->sum('amount');

      $totalPaid = StudentStatement::where('student_id', $studentId)
        ->where('transaction_type', 'credit')
        ->where('reference', 'not like', '%EXCESS_APPLICATION%')
        ->sum('amount');

      return [
        'total_billed' => $totalBilled,
        'total_paid' => $totalPaid,
        'current_balance' => $currentBalance,
      ];
    }

    // Get current term statements
    $termStatements = StudentStatement::where('student_id', $studentId)
      ->where('term_id', $currentTerm->id)
      ->orderBy('transaction_date', 'asc')
      ->orderBy('id', 'asc')
      ->get();

    if ($termStatements->isEmpty()) {
      return [
        'total_billed' => 0,
        'total_paid' => 0,
        'current_balance' => 0,
      ];
    }

    // FIXED: Calculate Total Billed from debit transactions only
    $totalBilled = $termStatements->where('transaction_type', 'debit')->sum('amount');

    // FIXED: Calculate Total Paid from credits, excluding EXCESS_APPLICATION
    $totalPaid = $termStatements->where('transaction_type', 'credit')
      ->filter(function ($statement) {
        return !str_contains($statement->reference, 'EXCESS_APPLICATION');
      })
      ->sum('amount');

    // Get current balance from latest statement
    $latestTermStatement = $termStatements->last();
    $currentBalance = $latestTermStatement ? (float) $latestTermStatement->balance : 0.0;

    // Stored balances are floored at 0, and an overpayment is parked in a <REF>_EXCESS
    // credit row instead. Report that unapplied credit as a negative balance so an
    // overpaid student reads as "overpaid" rather than "fully_paid". Same rule as
    // FeesCalculationService::calculateTermFees (excess_carried_forward).
    if ($currentBalance <= 0.0) {
      $unappliedExcess = self::unappliedExcess($termStatements);
      if ($unappliedExcess > 0.0) {
        $currentBalance = -$unappliedExcess;
      }
    }

    Log::info('Statement summary calculated for API', [
      'student_id' => $studentId,
      'term_id' => $currentTerm->id,
      'total_billed' => $totalBilled,
      'total_paid' => $totalPaid,
      'current_balance' => $currentBalance,
      'statement_count' => $termStatements->count()
    ]);

    return [
      'total_billed' => $totalBilled,
      'total_paid' => $totalPaid,
      'current_balance' => $currentBalance,
    ];
  }

  /**
   * Overpayment held on account for a term: <REF>_EXCESS credits less EXCESS_USED_ credits.
   */
  private static function unappliedExcess($termStatements): float
  {
    $credits = $termStatements->where('transaction_type', 'credit');
    $excess = $credits->filter(fn ($s) => str_ends_with((string) $s->reference, '_EXCESS'))->sum('amount');
    $used = $credits->filter(fn ($s) => str_starts_with((string) $s->reference, 'EXCESS_USED_'))->sum('amount');

    return max((float) $excess - (float) $used, 0.0);
  }

  /**
   * Update payment - uses student_name to disambiguate when multiple matches exist
   */
  public function updatePayment(Request $request): JsonResponse
  {
    $requestId = uniqid('payment_', true);
    Log::info("Starting payment update process", [
      'request_id' => $requestId,
      'request_data' => $request->except(['student_name']) // Don't log student name for privacy
    ]);

    try {
      $validated = $request->validate([
        'student_code' => 'required|string',
        'student_name' => 'nullable|string|min:2', // Name for disambiguation
        'legacy_code' => 'nullable|string',
        'amount_paid' => 'required|numeric|min:0',
        'reference' => 'required|string',
        'narration' => 'required|string',
        'payment_date' => 'nullable|date',
      ]);

      Log::info("Validation passed", [
        'request_id' => $requestId,
        'has_student_name' => isset($validated['student_name'])
      ]);

      // Find all students matching the code
      $matches = $this->findAllStudentsByCode($validated['student_code']);

      if ($matches->isEmpty()) {
        Log::warning("Student not found", [
          'request_id' => $requestId,
          'search_code' => $validated['student_code']
        ]);
        return response()->json(['message' => 'Student not found'], 404);
      }

      // Multiple matches found
      if ($matches->count() > 1) {
        // If student_name is provided, try to filter by name
        if (isset($validated['student_name']) && !empty($validated['student_name'])) {
          $nameFilteredMatches = $this->filterStudentsByName($matches, $validated['student_name']);

          if ($nameFilteredMatches->isEmpty()) {
            Log::warning("No student matched the provided name", [
              'request_id' => $requestId,
              'search_code' => $validated['student_code'],
              'name_provided' => 'yes'
            ]);

            $students = $matches->map(function ($match) {
              return $this->formatStudentResponse($match['student'], $match);
            })->values();

            return response()->json([
              'message' => 'No student matched the provided name. Please check the name and try again.',
              'multiple_matches' => true,
              'count' => $matches->count(),
              'search_code' => $validated['student_code'],
              'students' => $students,
              'hint' => 'You can use first name, surname, or other names to identify the student'
            ], 300);
          }

          // Still multiple matches even after name filtering
          if ($nameFilteredMatches->count() > 1) {
            Log::warning("Multiple students still matched after name filter", [
              'request_id' => $requestId,
              'search_code' => $validated['student_code'],
              'matches_after_filter' => $nameFilteredMatches->count()
            ]);

            $students = $nameFilteredMatches->map(function ($match) {
              return $this->formatStudentResponse($match['student'], $match);
            })->values();

            return response()->json([
              'message' => 'Multiple students matched. Please provide a more specific name.',
              'multiple_matches' => true,
              'count' => $nameFilteredMatches->count(),
              'search_code' => $validated['student_code'],
              'students' => $students,
              'hint' => 'Try including more parts of the name (e.g., "John Doe" instead of just "John")'
            ], 300);
          }

          // Exactly one match after name filtering - proceed with payment
          $student = $nameFilteredMatches->first()['student'];

        } else {
          // No name provided - ask for it
          Log::warning("Multiple students found - requiring name disambiguation", [
            'request_id' => $requestId,
            'search_code' => $validated['student_code'],
            'count' => $matches->count()
          ]);

          $students = $matches->map(function ($match) {
            return $this->formatStudentResponse($match['student'], $match);
          })->values();

          return response()->json([
            'message' => 'Multiple students found. Please provide student_name to specify which student.',
            'multiple_matches' => true,
            'count' => $matches->count(),
            'search_code' => $validated['student_code'],
            'students' => $students,
            'instruction' => 'Retry the request with the student_name field. You can use first name, surname, or other names.',
            'example' => 'Include "student_name": "John" or "student_name": "John Doe" in your request'
          ], 300);
        }
      } else {
        // Single match - proceed directly
        $student = $matches->first()['student'];

      }

      // Verify school exists
      if (!$student->school) {
        Log::warning("School not found for student", [
          'request_id' => $requestId,
          'student_id' => $student->id
        ]);
        return response()->json(['message' => 'School not found for this student'], 404);
      }

      $statement = null;

      // Process the payment
      $result = DB::transaction(function () use ($validated, $requestId, $student, &$statement) {
        $currentTerm = $student->school->terms()->where('is_current', 1)->first();

        if (!$currentTerm) {
          Log::warning("No current term found for the school", [
            'request_id' => $requestId,
            'school_id' => $student->school->id
          ]);
          throw new Exception('No active term found for this school.');
        }

        $paymentDate = $validated['payment_date'] ?? now();

        $feesResult = $this->feesCalculationService->processPayment(
          $student,
          (float)$validated['amount_paid'],
          $validated['reference'],
          $validated['narration'],
          $currentTerm,
          $paymentDate,
          ['channel' => 'api', 'method' => 'msacco', 'external_ref' => $validated['reference'], 'received_by_label' => 'MSACCO']
        );

        if (isset($feesResult['statement'])) {
          $statement = $feesResult['statement'];
        } else {
          $statement = StudentStatement::where('student_id', $student->id)
            ->where('reference', $validated['reference'])
            ->where('transaction_type', 'credit')
            ->orderBy('created_at', 'desc')
            ->first();
        }


        return [
          'message' => 'Payment updated successfully',
          'student' => [
            'id' => $student->id,
            'name' => trim("{$student->first_name} {$student->surname} {$student->other_names}"),
            'student_code' => $student->student_code,
            'legacy_code' => $student->legacy_code,
            'class' => $student->class ? $student->class->name : 'Unknown'
          ],
          'fees_debug' => $feesResult
        ];
      });

      // Broadcast payment event
      if ($statement) {
        $displayCode = $student->student_code ?? $student->legacy_code;

        $paymentData = [
          'id' => $statement->id,
          'student_name' => "{$student->first_name} {$student->surname}",
          'student_code' => $displayCode,
          'class' => $student->class ? $student->class->name : 'Unknown',
          'amount' => (float)$validated['amount_paid'],
          'reference' => $validated['reference'],
          'narration' => $validated['narration'],
          'date' => $statement->transaction_date,
          'timestamp' => $statement->created_at,
          'time_ago' => $statement->created_at->diffForHumans(),
          'school_id' => $student->school->id
        ];

        event(new FeePaymentReceived($paymentData));
      } else {
        Log::warning("No statement found for broadcasting", [
          'request_id' => $requestId,
          'student_id' => $student->id,
          'reference' => $validated['reference']
        ]);
      }

      return response()->json($result, 200);

    } catch (ValidationException $e) {
      Log::error("Validation error in payment update", [
        'request_id' => $requestId,
        'errors' => $e->errors()
      ]);
      return response()->json(['message' => 'Validation error', 'errors' => $e->errors()], 422);
    } catch (Exception $e) {
      Log::error("Error in payment update", [
        'request_id' => $requestId,
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      return response()->json(['message' => 'Error updating payment', 'error' => $e->getMessage()], 500);
    }
  }

  /**
   * Filter students by name match
   * Searches across first_name, surname, and other_names
   */
  private function filterStudentsByName($students, string $nameQuery)
  {
    $nameQuery = strtolower(trim($nameQuery));

    return $students->filter(function ($matchData) use ($nameQuery) {
      $student = $matchData['student'];

      // Build searchable name string
      $fullName = strtolower(trim(
        $student->first_name . ' ' .
        $student->surname . ' ' .
        ($student->other_names ?? '')
      ));

      // Check if any part of the name matches
      $nameParts = explode(' ', $nameQuery);

      foreach ($nameParts as $part) {
        if (empty($part)) continue;

        // If this part is found in the full name, consider it a match
        if (stripos($fullName, $part) !== false) {
          return true;
        }
      }

      return false;
    });
  }

  public function getRecentPayments($schoolId = null, $limit = 10): JsonResponse
  {
    try {
      // Always the signed-in user's own school; the id in the address is ignored
      // so nobody can read another school's payments by changing it.
      if (auth()->check() && auth()->user()->school_id) {
        $schoolId = auth()->user()->school_id;
      }

      if (!$schoolId) {
        return response()->json([
          'success' => false,
          'message' => 'School ID is required to fetch payments'
        ], 400);
      }

      $limit = min(max((int)$limit, 1), 20);
      $cacheKey = "recent_payments_{$schoolId}_{$limit}";

      $recentPayments = Cache::remember($cacheKey, 30, function () use ($schoolId, $limit) {
        return StudentStatement::select([
          'student_statements.id',
          'student_statements.amount',
          'student_statements.reference',
          'student_statements.narration',
          'student_statements.transaction_date',
          'student_statements.created_at',
          'students.first_name',
          'students.surname',
          'classes.name as class_name'
        ])
          ->join('students', 'student_statements.student_id', '=', 'students.id')
          ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
          ->where('student_statements.transaction_type', 'credit')
          ->where('student_statements.school_id', $schoolId)
          ->orderBy('student_statements.created_at', 'desc')
          ->limit($limit)
          ->get()
          ->map(function ($payment) {
            return [
              'id' => $payment->id,
              'student_name' => "{$payment->first_name} {$payment->surname}",
              'class' => $payment->class_name ?? 'Unknown Class',
              'amount' => $payment->amount,
              'reference' => $payment->reference,
              'narration' => $payment->narration,
              'date' => $payment->transaction_date,
              'timestamp' => $payment->created_at,
              'time_ago' => $payment->created_at->diffForHumans()
            ];
          });
      });

      return response()->json(['success' => true, 'data' => $recentPayments]);
    } catch (Exception $e) {
      Log::error("Error fetching recent payments: " . $e->getMessage(), [
        'school_id' => $schoolId,
        'limit' => $limit,
        'trace' => $e->getTraceAsString()
      ]);
      return response()->json(['success' => false, 'message' => 'Failed to retrieve recent payments'], 500);
    }
  }

  /**
   * Search and retrieve schools for external platform linking
   *
   * Unified endpoint supporting:
   * - Direct lookup by ID: ?id=123
   * - Direct lookup by msacco_number: ?msacco_number=MS12345
   * - Search by query: ?query=school+name
   *
   * @param SchoolSearchRequest $request
   * @return JsonResponse
   */

  public function searchSchools(SchoolSearchRequest $request): JsonResponse
  {
    $validated = $request->validated();

    try {
      // Priority 1: Direct lookup by ID (if provided and not empty)
      if (!empty($validated['id'])) {
        return $this->findSchoolById((int)$validated['id'], $validated);
      }

      // Priority 2: Direct lookup by msacco_number (if provided and not empty)
      if (!empty($validated['msacco_number'])) {
        return $this->findSchoolByMsacco($validated['msacco_number'], $validated);
      }

      // Priority 3: Search by query string (if provided and not empty)
      if (!empty($validated['query'])) {
        return $this->searchSchoolsByQuery($validated);
      }

      // Priority 4: Return all schools when no search parameters or empty parameters
      return $this->getAllSchools($validated);

    } catch (Exception $e) {
      Log::error('School search failed', [
        'params' => $request->except(['password', 'token']),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error searching for schools'
      ], 500);
    }
  }

  /**
   * Find school by internal ID
   */
  private function findSchoolById(int $id, array $options): JsonResponse
  {
    $includeInactive = !empty($options['include_inactive']);
    $cacheKey = "school:id:{$id}:" . ($includeInactive ? 'all' : 'active');

    $school = Cache::remember($cacheKey, self::SCHOOL_CACHE_TTL, function () use ($id) {
      return School::with(['terms' => fn($q) => $q->withoutSchoolScope()->where('is_current', 1)])
        ->withCount(['students', 'terms'])
        ->find($id);
    });

    if (!$school) {
      return response()->json([
        'success' => false,
        'message' => 'School not found',
        'context' => ['search_type' => 'id', 'search_value' => $id]
      ], 404);
    }

    if (!$includeInactive && !$school->is_active) {
      return response()->json([
        'success' => false,
        'message' => 'School is inactive',
        'context' => ['search_type' => 'id', 'search_value' => $id]
      ], 404);
    }

    return response()->json([
      'success' => true,
      'message' => 'School found',
      'count' => 1,
      'school' => $this->formatSchoolResponse($school)
    ]);
  }

  /**
   * Format school data for API response
   * Replaces both formatSchoolForLinking() and formatDetailedSchool()
   */
  private function formatSchoolResponse(School $school): array
  {
    $currentTerm = $school->terms->first();
    $levels = $this->decodeSchoolLevels($school->levels);

    return [
      // Core identification
      'id' => $school->id,
      'name' => $school->name,
      'msacco_number' => $school->msacco_number,
      'prefix' => $school->prefix,

      // Contact
      'email' => $school->email,
      'address' => $school->address,

      // Classification
      'type' => $school->type,
      'levels' => $levels,
      'is_active' => (bool)$school->is_active,

      // Statistics
      'student_count' => $school->students_count ?? 0,
      'term_count' => $school->terms_count ?? 0,

      // Current term
      'current_term' => $currentTerm ? [
        'id' => $currentTerm->id,
        'name' => $currentTerm->type,
        'year' => $currentTerm->academic_year,
        'start_date' => $currentTerm->start_date,
        'end_date' => $currentTerm->end_date
      ] : null,

      // External system linking data
      'linking' => [
        'identifier' => $school->msacco_number,
        'school_id' => $school->id,
        'school_name' => $school->name,
        'school_type' => $school->type,
        'verification' => [
          'name' => $school->name,
          'type' => $school->type,
          'student_count' => $school->students_count ?? 0,
          'is_active' => (bool)$school->is_active
        ]
      ],

      // Timestamps
      'created_at' => $school->created_at,
      'updated_at' => $school->updated_at
    ];
  }

  /**
   * Safely decode school levels JSON
   */
  private function decodeSchoolLevels(?string $levels): array
  {
    if (empty($levels)) {
      return [];
    }

    try {
      $decoded = json_decode($levels, true, 512, JSON_THROW_ON_ERROR);
      return is_array($decoded) ? $decoded : [];
    } catch (JsonException) {
      return [];
    }
  }

  /**
   * Find school by msacco_number
   */
  private function findSchoolByMsacco(string $msaccoNumber, array $options): JsonResponse
  {
    $includeInactive = !empty($options['include_inactive']);
    $cacheKey = "school:msacco:" . md5($msaccoNumber) . ":" . ($includeInactive ? 'all' : 'active');

    $school = Cache::remember($cacheKey, self::SCHOOL_CACHE_TTL, function () use ($msaccoNumber) {
      return School::with(['terms' => fn($q) => $q->withoutSchoolScope()->where('is_current', 1)])
        ->withCount(['students', 'terms'])
        ->where('msacco_number', $msaccoNumber)
        ->first();
    });

    if (!$school) {
      return response()->json([
        'success' => false,
        'message' => 'School not found',
        'context' => ['search_type' => 'msacco_number', 'search_value' => $msaccoNumber]
      ], 404);
    }

    if (!$includeInactive && !$school->is_active) {
      return response()->json([
        'success' => false,
        'message' => 'School is inactive',
        'context' => ['search_type' => 'msacco_number', 'search_value' => $msaccoNumber]
      ], 404);
    }

    return response()->json([
      'success' => true,
      'message' => 'School found',
      'count' => 1,
      'school' => $this->formatSchoolResponse($school)
    ]);
  }

  /**
   * Search schools by query string
   */
  private function searchSchoolsByQuery(array $options): JsonResponse
  {
    $query = trim($options['query']);
    $limit = min(max((int)($options['limit'] ?? self::SCHOOL_SEARCH_LIMIT), 1), self::SCHOOL_SEARCH_MAX_LIMIT);
    $includeInactive = !empty($options['include_inactive']);

    $cacheKey = "school:search:" . md5($query) . ":limit:{$limit}:" . ($includeInactive ? 'all' : 'active');

    $schools = Cache::remember($cacheKey, self::SCHOOL_CACHE_TTL, function () use ($query, $limit, $includeInactive) {
      $searchTerm = '%' . addcslashes($query, '%_\\') . '%';

      $builder = School::with(['terms' => fn($q) => $q->withoutSchoolScope()->where('is_current', 1)])
        ->withCount(['students', 'terms'])
        ->where(function ($q) use ($searchTerm) {
          $q->where('name', 'LIKE', $searchTerm)
            ->orWhere('msacco_number', 'LIKE', $searchTerm)
            ->orWhere('prefix', 'LIKE', $searchTerm);
        });

      if (!$includeInactive) {
        $builder->where('is_active', 1);
      }

      // Order by relevance: exact match > starts with > contains
      $escaped = addslashes($query);
      $builder->orderByRaw("
            CASE
                WHEN name = '{$escaped}' THEN 1
                WHEN msacco_number = '{$escaped}' THEN 2
                WHEN prefix = '{$escaped}' THEN 3
                WHEN name LIKE '{$escaped}%' THEN 4
                WHEN msacco_number LIKE '{$escaped}%' THEN 5
                WHEN prefix LIKE '{$escaped}%' THEN 6
                ELSE 7
            END, name ASC
        ");

      return $builder->limit($limit)->get();
    });

    if ($schools->isEmpty()) {
      return response()->json([
        'success' => false,
        'message' => 'No schools found matching your search criteria',
        'query' => $query
      ], 404);
    }

    return response()->json([
      'success' => true,
      'message' => $schools->count() === 1 ? 'School found' : 'Schools found',
      'count' => $schools->count(),
      'query' => $query,
      'schools' => $schools->map(fn($school) => $this->formatSchoolResponse($school))->values()
    ]);
  }

  private function getAllSchools(array $params): JsonResponse
  {
    $query = School::query();

    // Apply include_inactive filter if provided
    if (isset($params['include_inactive']) && !$params['include_inactive']) {
      $query->where('is_active', true);
    }

    // Apply limit if provided, default to reasonable number
    $limit = $params['limit'] ?? 20;
    $schools = $query->limit($limit)->get();

    return response()->json([
      'success' => true,
      'data' => $schools,
      'count' => $schools->count(),
      'message' => 'Returning all schools'
    ]);
  }

}

