<?php


namespace App\Services\students;

use App\Models\Classes;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentIdentifier;
use App\Models\StudentStatement;
use App\Models\Term;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\MessageBag;
use SplFileObject;


class StudentService
{
  public function areFeesStructuresSet(School $school): bool
  {
    $uniqueClassLevels = Classes::where('school_id', $school->id)->distinct('level')->pluck('level');

    foreach ($uniqueClassLevels as $classLevel) {
      $feeStructureExists = FeesStructure::where('class_level', $classLevel)->exists();
      if (!$feeStructureExists) {
        Log::debug('Fee structure missing for class level: ' . $classLevel);
        return false;
      }
    }
    return true;
  }

  public function parseBulkUpload(School $school, UploadedFile $file): array
  {
    try {
      Log::debug('Starting bulk upload parsing', [
        'school_id' => $school->id,
        'filename' => $file->getClientOriginalName(),
        'file_size' => $file->getSize()
      ]);

      if (!$file->isValid()) {
        throw new Exception("Invalid file upload. Please check the file and re-upload.");
      }

      $csv = new SplFileObject($file->getRealPath());
      $csv->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);

      $firstRow = $csv->fgetcsv();
      Log::debug('First CSV row: (skipped)', $firstRow ?: []);

      $headerRow = $csv->fgetcsv();
      if (!is_array($headerRow) || $headerRow === false) {
        throw new Exception("Unable to read the header row. The CSV file might be empty or corrupted.");
      }

      $header = array_map('trim', $headerRow);
      $header = array_map('strtolower', $header);

      $header = array_filter($header, function ($value) {
        return !empty($value);
      });
      $header = array_slice($header, 0, count($header) - 2);

      Log::debug('Processed CSV Header:', $header);

      $requiredHeaders = ['class stream', 'class name', 'first_name', 'surname', 'other_names'];
      $missingHeaders = array_diff($requiredHeaders, $header);

      if (!empty($missingHeaders)) {
        throw new Exception(
          "Missing required columns: " . implode(', ', $missingHeaders) .
          ". Please ensure your CSV file includes these headers."
        );
      }

      $data = [];
      $rowCount = 0;
      $lastStudentCode = $this->getLastStudentCode($school->id);

      while (!$csv->eof()) {
        $row = $csv->fgetcsv();

        if ($row === false || !is_array($row) || count(array_filter($row)) === 0) {
          continue;
        }

        $row = array_slice($row, 0, count($header));

        if (count($row) === count($header)) {
          $rowData = array_combine($header, $row);

          if (isset($rowData['gender'])) {
            $gender = strtolower(trim($rowData['gender']));
            $rowData['gender'] = match ($gender) {
              'M', 'm', 'male' => 'Male',
              'F', 'f', 'female' => 'Female',
              default => null
            };
          }

          $relevantColumns = array_slice($rowData, 0, -2);
          $nonEmptyCount = count(array_filter($relevantColumns, function ($value) {
            return trim($value) !== '' && trim($value) !== 'n/a';
          }));

          if ($nonEmptyCount < 3) {
            Log::debug("Filtered out incomplete row at index $rowCount: ", $rowData);
            continue;
          }

//          $rowData['student_code'] = $this->generateStudentCode($school, $lastStudentCode);
//          $lastStudentCode++;

          // Handle legacy_code column
          $legacyCode = trim($rowData['legacy_code'] ?? '');
          if (!empty($legacyCode) && strlen($legacyCode) <= 191) {
            $rowData['student_code'] = null;  // LEGACY-ONLY
            $rowData['legacy_code'] = $legacyCode;
          } else {
            $rowData['student_code'] = $this->generateStudentCode($school, $lastStudentCode);
            $lastStudentCode++;
            unset($rowData['legacy_code']);
          }

          $data[] = $rowData;
          $rowCount++;
        } else {
          Log::warning('Skipping row due to length mismatch', [
            'row' => $row,
            'header_count' => count($header),
            'row_count' => count($row)
          ]);
        }
      }

      if (empty($data)) {
        throw new Exception(
          "No valid data found in the CSV file. Possible reasons:" .
          "\n- File might be empty" .
          "\n- Headers might be incorrect" .
          "\n- Data might not align with expected format" .
          "\n- Last two columns might contain unexpected data"
        );
      }

      Log::info('Bulk upload parsing successful', [
        'school_id' => $school->id,
        'total_rows_processed' => $rowCount
      ]);

      return $data;

    } catch (Exception $e) {
      Log::error('Bulk upload parsing failed', [
        'message' => $e->getMessage(),
        'file' => $file->getClientOriginalName(),
        'school_id' => $school->id,
        'full_exception' => $e
      ]);

      throw new Exception(
        "Bulk Upload Error: " . $e->getMessage() .
        "\n\nTroubleshooting Tips:" .
        "\n- Verify CSV file format" .
        "\n- Check column headers match: class stream, class name, first_name, surname, other_names" .
        "\n- Ensure no extra columns at the end of the file" .
        "\n- Remove any empty rows" .
        "\n- Check for special characters or formatting issues"
      );
    }
  }

  protected function getLastStudentCode($schoolId): int
  {
    $lastStudent = Student::where('school_id', $schoolId)->orderBy('student_code', 'desc')->first();
    if ($lastStudent) {
      $prefixLength = strlen($lastStudent->school->prefix);
      return (int)substr($lastStudent->student_code, $prefixLength);
    }
    return 0;
  }

  public function generateStudentCode(School $school, int $lastCodeNumber): string
  {
    $schoolPrefix = $this->generateSchoolPrefix($school);
    $newNumber = $lastCodeNumber + 1;
    $studentNumber = sprintf('%05d', $newNumber);
    return $schoolPrefix . $studentNumber;
  }

  public function generateSchoolPrefix(School $school): string
  {
    return $school->prefix;
  }


  public function handleBulkUpload(School $school, array $data): array
  {
    $results = [
      'processed_count' => 0,
      'errors' => [],
      'duplicates' => [],
    ];

    $currentTermId = $this->getCurrentTermId($school->id);

    if (!$currentTermId) {
      session()->flash('error', 'No valid term found. Please ensure there is a current term set, a valid term with dates, or a future term set up.');
      return $results;
    }

    Log::info('Using term_id for upload', ['term_id' => $currentTermId]);

    $levelToOrder = [
      'Baby' => 1, 'Middle' => 2, 'Top' => 3, 'P1' => 4, 'P2' => 5, 'P3' => 6,
      'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10, 'S1' => 11, 'S2' => 12,
      'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16, 'First Year' => 17,
      'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20,
    ];

    $availableClasses = Classes::where('school_id', $school->id)->get();
    $classMappings = $availableClasses->mapWithKeys(function ($class) use ($levelToOrder) {
      return [$class->name . '_' . $class->order => $class->id];
    })->toArray();

    Log::debug('Class Mappings', [
      'mappings' => $classMappings,
      'available_classes' => $availableClasses->toArray()
    ]);

    $allowedStudentTypes = ['default', 'USE', 'UPOLET', 'Non-USE', 'Non-UPOLET'];
    $allowedSections = ['day', 'boarding'];

    $preparedStudents = [];
    $lastCodeNumber = $this->getLastStudentCode($school->id);

    foreach ($data['students'] as $index => $studentData) {
      $rowIndex = $index + 3;
      $studentData = array_change_key_case($studentData, CASE_LOWER);

      $firstName = $studentData['first_name'] ?? 'Unknown';
      $surname = $studentData['surname'] ?? 'Unknown';

      // Date of birth validation
      if (!empty($studentData['date_of_birth'])) {
        $parsedDate = $this->parseDate($studentData['date_of_birth']);
        if ($parsedDate === null) {
          $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Invalid date format for 'date_of_birth'. Please correct it.";
          continue;
        }
        $studentData['date_of_birth'] = $parsedDate;
      } else {
        $studentData['date_of_birth'] = $this->parseDate('2010-01-01');
      }

      // Class validation
      $classStream = trim($studentData['class stream'] ?? '');
      $className = trim($studentData['class name'] ?? '');
      $order = $levelToOrder[$className] ?? null;

      if (!$order) {
        $results['errors'][] = "Row $rowIndex: Invalid 'class name' ($className). Please check row $rowIndex in your file.";
        continue;
      }

      $classKey = $classStream . '_' . $order;

      if (!isset($classMappings[$classKey])) {
        $results['errors'][] = "Row $rowIndex: Invalid combination of 'class stream' ($classStream) and 'class name' ($className). Please correct it.";
        continue;
      }

      $classId = $classMappings[$classKey];

      // Check for duplicates
      $existingStudent = Student::where('school_id', $school->id)
        ->where('first_name', $studentData['first_name'])
        ->where('surname', $studentData['surname'])
        ->where('other_names', $studentData['other_names'] ?? null)
        ->where('class_id', $classId)
        ->first();

      if ($existingStudent) {
        $results['duplicates'][] = [
          'existing' => $existingStudent->toArray(),
          'new' => $studentData,
        ];
        continue;
      }

      // Legacy code validation
      if (!empty($studentData['legacy_code'])) {
        $legacyCodeTrimmed = trim($studentData['legacy_code']);
        if (strlen($legacyCodeTrimmed) < 3) {
          $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'legacy_code' must be at least 3 characters long. Current value: '$legacyCodeTrimmed'.";
          continue;
        }

        // Check for duplicate legacy codes with composite uniqueness
        // A legacy code is only a true duplicate if:
        // 1. It exists in this school
        // 2. AND it belongs to a DIFFERENT student (different name/class combination)
        $existingWithLegacyCode = Student::where('school_id', $school->id)
          ->where('legacy_code', $legacyCodeTrimmed)
          ->first();

        if ($existingWithLegacyCode) {
          // Check if this is the same student being re-imported
          $isSameStudent = $existingWithLegacyCode->first_name === $studentData['first_name']
            && $existingWithLegacyCode->surname === $studentData['surname']
            && $existingWithLegacyCode->class_id === $classId
            && ($existingWithLegacyCode->other_names ?? null) === ($studentData['other_names'] ?? null);

          if (!$isSameStudent) {
            // Different student with same legacy code - this is a real conflict
            $existingClassName = $existingWithLegacyCode->class->name ?? 'N/A';
            $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Legacy code '$legacyCodeTrimmed' is already assigned to a different student ({$existingWithLegacyCode->first_name} {$existingWithLegacyCode->surname}) in class {$existingClassName}.";
            continue;
          }

          // Same student found - skip this row (already in system)
          $results['duplicates'][] = [
            'type' => 'legacy_code_match',
            'reason' => 'Same student with matching legacy code already exists',
            'existing_id' => $existingWithLegacyCode->id,
            'row_index' => $rowIndex,
            'student' => "$firstName $surname",
            'legacy_code' => $legacyCodeTrimmed,
          ];
          continue;
        }
      }

      // Student type validation
      if (!isset($studentData['student_type']) || empty(trim($studentData['student_type']))) {
        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'student_type' is mandatory. Please provide a valid value.";
        continue;
      }
      $studentType = trim($studentData['student_type']);
      if (!in_array($studentType, $allowedStudentTypes, true)) {
        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Invalid 'student_type' ($studentType). Allowed values are: " . implode(', ', $allowedStudentTypes) . ".";
        continue;
      }

      // Section validation
      if (!isset($studentData['section']) || empty(trim($studentData['section']))) {
        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'section' is mandatory. Please provide a valid value.";
        continue;
      }
      $section = trim($studentData['section']);
      if (!in_array($section, $allowedSections, true)) {
        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Invalid 'section' ($section). Allowed values are: " . implode(', ', $allowedSections) . ".";
        continue;
      }

      // Fees balance validation
      if (!isset($studentData['fees_balance']) || $studentData['fees_balance'] === '') {
        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'fees_balance' is mandatory. Please provide a valid value.";
        continue;
      }
      if (!is_numeric($studentData['fees_balance'])) {
        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'fees_balance' must be a valid number.";
        continue;
      }
      $feesBalance = (float)($studentData['fees_balance']);

      $amountPaid = 0;
      $balance = $feesBalance;

      // Student code generation
      $studentCode = null;
      $legacyCode = null;

      if (!empty($studentData['legacy_code'])) {
        $legacyCode = trim($studentData['legacy_code']);
        Log::info("Using legacy code for student", [
          'student' => "$firstName $surname",
          'legacy_code' => $legacyCode
        ]);
      } else {
        $studentCode = $this->generateStudentCode($school, $lastCodeNumber);
        $lastCodeNumber++;
        Log::info("Generated canonical code for student", [
          'student' => "$firstName $surname",
          'student_code' => $studentCode
        ]);
      }

      $uploadReference = 'BULK_UPLOAD_FEES_' . now()->format('YmdHis');

      $preparedStudents[] = [
        'row_index' => $rowIndex, // Track row number for error reporting
        'student_code' => $studentCode,
        'legacy_code' => $legacyCode,
        'first_name' => $studentData['first_name'],
        'surname' => $studentData['surname'],
        'other_names' => $studentData['other_names'] ?? null,
        'class_id' => $classId,
        'school_id' => $school->id,
        'fees_balance' => $balance,
        'gender' => $studentData['gender'] ?? null,
        'date_of_birth' => $studentData['date_of_birth'] ?? null,
        'student_type' => $studentData['student_type'] ?? 'default',
        'nationality' => $studentData['nationality'] ?? null,
        'religion' => $studentData['religion'] ?? null,
        'district' => $studentData['district'] ?? null,
        'section' => $studentData['section'] ?? null,
        'house' => $studentData['house'] ?? null,
        'NIN' => $studentData['NIN'] ?? null,
        'LIN' => $studentData['LIN'] ?? null,
        'parent_guardian' => $studentData['parent_guardian'] ?? null,
        'parent_guardian_contact' => $studentData['parent_guardian_contact'] ?? null,
        'student_statement' => [
          'school_id' => $school->id,
          'transaction_date' => now(),
          'transaction_type' => 'debit',
          'description' => 'Fees to be paid',
          'amount' => $feesBalance,
          'balance' => $balance,
          'term_id' => $currentTermId,
          'narration' => 'Initial due amount',
          'reference' => $uploadReference,
          'created_at' => now(),
          'updated_at' => now(),
        ],
        'student_fees' => [
          'school_id' => $school->id,
          'amount_paid' => $amountPaid,
          'amount_due' => $balance,
          'expected_amount' => $feesBalance,
          'term_id' => $currentTermId,
          'payment_date' => now(),
          'reference' => $uploadReference,
          'created_at' => now(),
          'updated_at' => now(),
        ]
      ];
    }

    if (!empty($results['errors'])) {
      session()->flash('error', 'Upload failed due to validation errors.');
      session()->flash('errors', new MessageBag($results['errors']));
      Log::error('Bulk upload failed', $results);
      return $results;
    }

    try {
      DB::transaction(function () use ($school, $currentTermId, $preparedStudents, &$results) {
        foreach ($preparedStudents as $studentData) {
          try {
            $rowIndex = $studentData['row_index'];
            $firstName = $studentData['first_name'];
            $surname = $studentData['surname'];
            $legacyCode = $studentData['legacy_code'];
            $studentCode = $studentData['student_code'];

            $studentRecord = collect($studentData)->except(['student_statement', 'student_fees', 'row_index'])->toArray();
            $student = Student::create($studentRecord);

            // Create StudentIdentifier only if legacy_code exists
            if ($student->legacy_code) {
              StudentIdentifier::create([
                'student_id' => $student->id,
                'school_id' => $school->id,
                'type' => 'legacy',
                'code' => $student->legacy_code,
                'source' => 'bulk-import-' . now()->format('Y'),
                'preferred_display' => true,
              ]);

              Log::info('Created StudentIdentifier for legacy code', [
                'student_id' => $student->id,
                'legacy_code' => $student->legacy_code
              ]);
            }

            $studentStatement = $studentData['student_statement'];
            $studentStatement['student_id'] = $student->id;
            $studentStatement['term_id'] = $currentTermId;
            StudentStatement::create($studentStatement);

            $studentFees = $studentData['student_fees'];
            $studentFees['student_id'] = $student->id;
            Fees::create($studentFees);

            $results['processed_count']++;

          } catch (QueryException $e) {
            // Capture duplicate error details at row level
            $errorCode = $e->errorInfo[1] ?? null;
            $errorMessage = "Row $rowIndex (Student: $firstName $surname): ";

            if ($errorCode === 1062) { // Duplicate entry
              $duplicateInfo = $this->extractDuplicateInfo($e, $studentCode, $legacyCode);
              $errorMessage .= "Duplicate record detected. " . $duplicateInfo;
            } else {
              $errorMessage .= "Failed to save student data. ";
              $errorMessage .= match ($errorCode) {
                1048 => 'Required information is missing. Please check that all mandatory fields are filled.',
                1452 => 'Invalid reference data detected. Please ensure all classes and terms exist in the system.',
                1406 => 'Some data exceeds the maximum allowed length. Please shorten text fields and try again.',
                default => 'Please contact support if the problem persists.',
              };
            }

            $results['errors'][] = $errorMessage;

            Log::error('Failed to create student in bulk upload', [
              'row_index' => $rowIndex,
              'student' => "$firstName $surname",
              'student_code' => $studentCode,
              'legacy_code' => $legacyCode,
              'error_code' => $errorCode,
              'exception' => $e->getMessage(),
              'school_id' => $school->id
            ]);

            throw $e; // Re-throw to rollback transaction
          }
        }
      });

      session()->flash('success', 'Upload successful with ' . $results['processed_count'] . ' records processed.');

    } catch (QueryException $e) {
      // Only show this if we have detailed row-level errors already captured
      if (empty($results['errors'])) {
        $errorCode = $e->errorInfo[1] ?? null;
        $errorMessage = 'An error occurred while saving student data. ';

        $errorMessage .= match ($errorCode) {
          1062 => 'A duplicate record was detected. Please review your data and ensure all student codes and legacy codes are unique.',
          1048 => 'Required information is missing. Please check that all mandatory fields are filled.',
          1452 => 'Invalid reference data detected. Please ensure all classes and terms exist in the system.',
          1406 => 'Some data exceeds the maximum allowed length. Please shorten text fields and try again.',
          default => 'Please contact support if the problem persists.',
        };

        $results['errors'][] = $errorMessage;
      }

      Log::error('Bulk upload failed during transaction', [
        'exception' => $e->getMessage(),
        'error_code' => $e->errorInfo[1] ?? null,
        'school_id' => $school->id
      ]);

      session()->flash('error', 'Upload failed. Please see details below.');
      session()->flash('errors', new MessageBag($results['errors']));

    } catch (Exception $e) {
      Log::error('Bulk upload failed during transaction', [
        'exception' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'school_id' => $school->id
      ]);

      session()->flash('error', 'An unexpected error occurred during the upload process. Please try again or contact support if the issue persists.');
    }

    return $results;
  }

  public function getCurrentTermId(int $schoolId): ?int
  {
    $currentDate = Carbon::now();

    $term = Term::where('school_id', $schoolId)
      ->where('is_current', 1)
      ->first();

    if ($term) {
      return $term->id;
    }

    $term = Term::where('school_id', $schoolId)
      ->where('start_date', '<=', $currentDate)
      ->where('end_date', '>=', $currentDate)
      ->first();

    if ($term) {
      return $term->id;
    }

    $term = Term::where('school_id', $schoolId)
      ->where('start_date', '>', $currentDate)
      ->orderBy('start_date', 'asc')
      ->first();

    if ($term) {
      return $term->id;
    }

    return null;
  }

  private function parseDate($dateString): ?string
  {
    if (empty($dateString)) {
      Log::debug('Date string is empty');
      return null;
    }

    Log::debug('Original date string: ' . $dateString);

    $dateString = trim($dateString);
    $dateString = preg_replace('/[^0-9\/-]/', '', $dateString);
    $dateString = preg_replace('/\/+/', '/', $dateString);

    if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $dateString)) {
      $parts = explode('/', $dateString);
      if (checkdate((int)$parts[1], (int)$parts[0], (int)$parts[2])) {
        return sprintf('%04d-%02d-%02d', $parts[2], $parts[1], $parts[0]);
      }
    }

    $formats = ['d/m/Y', 'Y-m-d', 'm/d/Y', 'Y/m/d', 'Y/d/m'];

    foreach ($formats as $format) {
      $date = DateTime::createFromFormat($format, $dateString);
      if ($date && checkdate((int)$date->format('m'), (int)$date->format('d'), (int)$date->format('Y'))) {
        $formattedDate = $date->format('Y-m-d');
        Log::debug("Successfully parsed date ({$dateString}) as {$formattedDate} using format {$format}");
        return $formattedDate;
      }
    }

    Log::error("Failed to parse date: {$dateString}");
    return null;
  }

  /**
   * Extract detailed duplicate information from the exception message
   */
  private function extractDuplicateInfo($exception, $studentCode, $legacyCode): string
  {
    $message = $exception->getMessage();

    // Try to identify which field caused the duplicate
    if (str_contains($message, 'student_code') || str_contains($message, 'student_code_unique')) {
      return "Student code '$studentCode' is already in use. Please ensure each student has a unique code.";
    }

    if (str_contains($message, 'legacy_code')) {
      return "Legacy code '$legacyCode' is already in use. Please ensure each legacy code is unique within this school.";
    }

    if (str_contains($message, 'NIN')) {
      return "The National ID Number (NIN) provided is already assigned to another student in this school.";
    }

    // Default detailed message
    return "A duplicate value was detected. Please check student codes, legacy codes, and national ID numbers. Error details have been logged.";
  }

//  public function handleBulkUpload(School $school, array $data): array
//  {
//    $results = [
//      'processed_count' => 0,
//      'errors' => [],
//      'duplicates' => [],
//    ];
//
//    $currentTermId = $this->getCurrentTermId($school->id);
//
//    if (!$currentTermId) {
//      session()->flash('error', 'No valid term found. Please ensure there is a current term set, a valid term with dates, or a future term set up.');
//      return $results;
//    }
//
//    Log::info('Using term_id for upload', ['term_id' => $currentTermId]);
//
//    $levelToOrder = [
//      'Baby' => 1, 'Middle' => 2, 'Top' => 3, 'P1' => 4, 'P2' => 5, 'P3' => 6,
//      'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10, 'S1' => 11, 'S2' => 12,
//      'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16, 'First Year' => 17,
//      'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20,
//    ];
//
//    $availableClasses = Classes::where('school_id', $school->id)->get();
//    $classMappings = $availableClasses->mapWithKeys(function ($class) use ($levelToOrder) {
//      return [$class->name . '_' . $class->order => $class->id];
//    })->toArray();
//
//    Log::debug('Class Mappings', [
//      'mappings' => $classMappings,
//      'available_classes' => $availableClasses->toArray()
//    ]);
//
//    $allowedStudentTypes = ['default', 'USE', 'UPOLET', 'Non-USE', 'Non-UPOLET'];
//    $allowedSections = ['day', 'boarding'];
//
//    $preparedStudents = [];
//    $lastCodeNumber = $this->getLastStudentCode($school->id);
//
//    foreach ($data['students'] as $index => $studentData) {
//      $rowIndex = $index + 3;
//      $studentData = array_change_key_case($studentData, CASE_LOWER);
//
//      $firstName = $studentData['first_name'] ?? 'Unknown';
//      $surname = $studentData['surname'] ?? 'Unknown';
//
//      // Date of birth validation
//      if (!empty($studentData['date_of_birth'])) {
//        $parsedDate = $this->parseDate($studentData['date_of_birth']);
//        if ($parsedDate === null) {
//          $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Invalid date format for 'date_of_birth'. Please correct it.";
//          continue;
//        }
//        $studentData['date_of_birth'] = $parsedDate;
//      } else {
//        $studentData['date_of_birth'] = $this->parseDate('2010-01-01');
//      }
//
//      // Class validation
//      $classStream = trim($studentData['class stream'] ?? '');
//      $className = trim($studentData['class name'] ?? '');
//      $order = $levelToOrder[$className] ?? null;
//
//      if (!$order) {
//        $results['errors'][] = "Row $rowIndex: Invalid 'class name' ($className). Please check row $rowIndex in your file.";
//        continue;
//      }
//
//      $classKey = $classStream . '_' . $order;
//
//      if (!isset($classMappings[$classKey])) {
//        $results['errors'][] = "Row $rowIndex: Invalid combination of 'class stream' ($classStream) and 'class name' ($className). Please correct it.";
//        continue;
//      }
//
//      $classId = $classMappings[$classKey];
//
//      // Check for duplicates
//      $existingStudent = Student::where('school_id', $school->id)
//        ->where('first_name', $studentData['first_name'])
//        ->where('surname', $studentData['surname'])
//        ->where('other_names', $studentData['other_names'] ?? null)
//        ->where('class_id', $classId)
//        ->first();
//
//      if ($existingStudent) {
//        $results['duplicates'][] = [
//          'existing' => $existingStudent->toArray(),
//          'new' => $studentData,
//        ];
//        continue;
//      }
//
//      // Legacy code validation
//      if (!empty($studentData['legacy_code'])) {
//        $legacyCodeTrimmed = trim($studentData['legacy_code']);
//        if (strlen($legacyCodeTrimmed) < 3) {
//          $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'legacy_code' must be at least 3 characters long. Current value: '$legacyCodeTrimmed'.";
//          continue;
//        }
//
//        // Check for duplicate legacy codes in this school
//        $duplicateLegacyCode = Student::where('school_id', $school->id)
//          ->where('legacy_code', $legacyCodeTrimmed)
//          ->first();
//
//        if ($duplicateLegacyCode) {
//          $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Legacy code '$legacyCodeTrimmed' is already assigned to another student ({$duplicateLegacyCode->first_name} {$duplicateLegacyCode->surname}).";
//          continue;
//        }
//      }
//
//      // Student type validation
//      if (!isset($studentData['student_type']) || empty(trim($studentData['student_type']))) {
//        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'student_type' is mandatory. Please provide a valid value.";
//        continue;
//      }
//      $studentType = trim($studentData['student_type']);
//      if (!in_array($studentType, $allowedStudentTypes, true)) {
//        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Invalid 'student_type' ($studentType). Allowed values are: " . implode(', ', $allowedStudentTypes) . ".";
//        continue;
//      }
//
//      // Section validation
//      if (!isset($studentData['section']) || empty(trim($studentData['section']))) {
//        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'section' is mandatory. Please provide a valid value.";
//        continue;
//      }
//      $section = trim($studentData['section']);
//      if (!in_array($section, $allowedSections, true)) {
//        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): Invalid 'section' ($section). Allowed values are: " . implode(', ', $allowedSections) . ".";
//        continue;
//      }
//
//      // Fees balance validation
//      if (!isset($studentData['fees_balance']) || $studentData['fees_balance'] === '') {
//        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'fees_balance' is mandatory. Please provide a valid value.";
//        continue;
//      }
//      if (!is_numeric($studentData['fees_balance'])) {
//        $results['errors'][] = "Row $rowIndex (Student: $firstName $surname): 'fees_balance' must be a valid number.";
//        continue;
//      }
//      $feesBalance = (float)($studentData['fees_balance']);
//
//      $amountPaid = 0;
//      $balance = $feesBalance;
//
//      // Student code generation
//      $studentCode = null;
//      $legacyCode = null;
//
//      if (!empty($studentData['legacy_code'])) {
//        $legacyCode = trim($studentData['legacy_code']);
//        Log::info("Using legacy code for student", [
//          'student' => "$firstName $surname",
//          'legacy_code' => $legacyCode
//        ]);
//      } else {
//        $studentCode = $this->generateStudentCode($school, $lastCodeNumber);
//        $lastCodeNumber++;
//        Log::info("Generated canonical code for student", [
//          'student' => "$firstName $surname",
//          'student_code' => $studentCode
//        ]);
//      }
//
//      $uploadReference = 'BULK_UPLOAD_FEES_' . now()->format('YmdHis');
//
//      $preparedStudents[] = [
//        'student_code' => $studentCode,
//        'legacy_code' => $legacyCode,
//        'first_name' => $studentData['first_name'],
//        'surname' => $studentData['surname'],
//        'other_names' => $studentData['other_names'] ?? null,
//        'class_id' => $classId,
//        'school_id' => $school->id,
//        'fees_balance' => $balance,
//        'gender' => $studentData['gender'] ?? null,
//        'date_of_birth' => $studentData['date_of_birth'] ?? null,
//        'student_type' => $studentData['student_type'] ?? 'default',
//        'nationality' => $studentData['nationality'] ?? null,
//        'religion' => $studentData['religion'] ?? null,
//        'district' => $studentData['district'] ?? null,
//        'section' => $studentData['section'] ?? null,
//        'house' => $studentData['house'] ?? null,
//        'NIN' => $studentData['NIN'] ?? null,
//        'LIN' => $studentData['LIN'] ?? null,
//        'parent_guardian' => $studentData['parent_guardian'] ?? null,
//        'parent_guardian_contact' => $studentData['parent_guardian_contact'] ?? null,
//        'student_statement' => [
//          'school_id' => $school->id,
//          'transaction_date' => now(),
//          'transaction_type' => 'debit',
//          'description' => 'Fees to be paid',
//          'amount' => $feesBalance,
//          'balance' => $balance,
//          'term_id' => $currentTermId,
//          'narration' => 'Initial due amount',
//          'reference' => $uploadReference,
//          'created_at' => now(),
//          'updated_at' => now(),
//        ],
//        'student_fees' => [
//          'school_id' => $school->id,
//          'amount_paid' => $amountPaid,
//          'amount_due' => $balance,
//          'expected_amount' => $feesBalance,
//          'term_id' => $currentTermId,
//          'payment_date' => now(),
//          'reference' => $uploadReference,
//          'created_at' => now(),
//          'updated_at' => now(),
//        ]
//      ];
//    }
//
//    if (!empty($results['errors'])) {
//      session()->flash('error', 'Upload failed due to validation errors.');
//      session()->flash('errors', new MessageBag($results['errors']));
//      Log::error('Bulk upload failed', $results);
//      return $results;
//    }
//
//    try {
//      DB::transaction(function () use ($school, $currentTermId, $preparedStudents, &$results) {
//        foreach ($preparedStudents as $studentData) {
//          $studentRecord = collect($studentData)->except(['student_statement', 'student_fees'])->toArray();
//          $student = Student::create($studentRecord);
//
//          // Create StudentIdentifier only if legacy_code exists
//          if ($student->legacy_code) {
//            StudentIdentifier::create([
//              'student_id' => $student->id,
//              'school_id' => $school->id,
//              'type' => 'legacy',
//              'code' => $student->legacy_code,
//              'source' => 'bulk-import-' . now()->format('Y'),
//              'preferred_display' => true,
//            ]);
//
//            Log::info('Created StudentIdentifier for legacy code', [
//              'student_id' => $student->id,
//              'legacy_code' => $student->legacy_code
//            ]);
//          }
//
//          $studentStatement = $studentData['student_statement'];
//          $studentStatement['student_id'] = $student->id;
//          $studentStatement['term_id'] = $currentTermId;
//          StudentStatement::create($studentStatement);
//
//          $studentFees = $studentData['student_fees'];
//          $studentFees['student_id'] = $student->id;
//          Fees::create($studentFees);
//
//          $results['processed_count']++;
//        }
//      });
//
//      session()->flash('success', 'Upload successful with ' . $results['processed_count'] . ' records processed.');
//
//    } catch (QueryException $e) {
//      // ✅ Handle SQL-specific errors with user-friendly messages
//      $errorCode = $e->errorInfo[1] ?? null;
//      $errorMessage = 'An error occurred while saving student data. ';
//
//      // Common SQL error codes
//      $errorMessage .= match ($errorCode) {
//        1062 => 'A duplicate record was detected. Please ensure all student codes and legacy codes are unique.',
//        1048 => 'Required information is missing. Please check that all mandatory fields are filled.',
//        1452 => 'Invalid reference data detected. Please ensure all classes and terms exist in the system.',
//        1406 => 'Some data exceeds the maximum allowed length. Please shorten text fields and try again.',
//        default => 'Please contact support if the problem persists.',
//      };
//
//      Log::error('Bulk upload failed during transaction', [
//        'exception' => $e->getMessage(),
//        'error_code' => $errorCode,
//        'school_id' => $school->id
//      ]);
//
//      session()->flash('error', $errorMessage);
//
//    } catch (Exception $e) {
//      // ✅ Handle general exceptions
//      Log::error('Bulk upload failed during transaction', [
//        'exception' => $e->getMessage(),
//        'trace' => $e->getTraceAsString(),
//        'school_id' => $school->id
//      ]);
//
//      session()->flash('error', 'An unexpected error occurred during the upload process. Please try again or contact support if the issue persists.');
//    }
//
//    return $results;
//  }

  private function validateDate($date, $format = 'Y-m-d'): bool
  {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
  }
}
