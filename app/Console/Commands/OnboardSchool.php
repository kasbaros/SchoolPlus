<?php

namespace App\Console\Commands;

use App\Mail\SchoolOnboardingMail;
use App\Models\School;
use App\Models\SetupToken;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DefaultDepartmentsSeeder;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use League\Csv\Reader;
use Spatie\Permission\Models\Role;

class OnboardSchool extends Command
{
  protected $signature = 'school:onboard {--dry-run : Run without making changes}';
  protected $description = 'Onboard a new school or multiple schools from a CSV file';
  protected array $validChars = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K', 'L', 'M', 'N', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
  private Client $client;
  private array $schoolTypes = ['pre-primary', 'primary', 'nursery-primary', 'secondary', 'tertiary'];

  private array $levelsByType = [
    'pre-primary' => ['Baby', 'Middle', 'Top'],
    'primary' => ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7'],
    'nursery-primary' => ['Baby', 'Middle', 'Top', 'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7'],
    'secondary' => ['S1', 'S2', 'S3', 'S4', 'S5', 'S6'],
    'tertiary' => ['First Year', 'Second Year', 'Third Year', 'Fourth Year']
  ];
  private int $maxPrefixLength = 5;
  private int $maxIterations = 1000;

  public function __construct()
  {
    parent::__construct();
    $this->client = new Client([
      'timeout' => 10,
      'connect_timeout' => 5,
      'http_errors' => true,
    ]);
  }

  public function handle(): int
  {
    $this->info('Welcome to the School Onboarding Process!');

    try {
      do {
        $choice = $this->choice(
          'How would you like to onboard schools?',
          ['Single school', 'Bulk onboard from CSV', 'Exit']
        );
        $this->processChoice($choice);
      } while ($this->confirm('Do you want to perform another onboarding operation?', true));

      $this->info('School onboarding process completed.');
      return self::SUCCESS;
    } catch (Exception $e) {
      Log::error('School onboarding process failed', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      $this->error('Onboarding process failed: ' . $e->getMessage());
      return self::FAILURE;
    }
  }

  private function processChoice(string $choice): void
  {
    switch ($choice) {
      case 'Single school':
        $this->individualOnboard();
        break;
      case 'Bulk onboard from CSV':
        $this->bulkOnboard();
        break;
      case 'Exit':
        $this->info('Exiting the onboarding process.');
        exit(0);
    }
  }

  private function individualOnboard(): void
  {

    $schoolData = $this->collectSchoolData();

    if (empty($schoolData)) {
      $this->info('Onboarding cancelled.');
      return;
    }

    $this->displayReviewInfo($schoolData);

    if ($this->confirm('Do you want to proceed with school onboarding?', true)) {
      try {
        $this->processSchoolCreation($schoolData);
        $this->info('School onboarded successfully! An email has been sent with setup instructions.');
      } catch (Exception $e) {
        $this->handleOnboardingError($e);
      }
    }
  }

  private function collectSchoolData(): array
  {
    $msaccoNumber = $this->askForMsaccoNumber();

    $kycResult = $this->fetchAndVerifyKycData($msaccoNumber);

    if (!$kycResult['success']) {
      $this->error($kycResult['message']);
      if ($this->confirm('Would you like to try again with a different MSACCO number?', true)) {
        return $this->collectSchoolData();
      }
      return [];
    }

    $email = $this->askForEmail();
    $type = $this->askForSchoolType();
    $levels = $this->getLevelsForSchoolType($type);

    try {
      $prefix = $this->generateNextPrefix();

    } catch (Exception $e) {
      Log::error('Failed to generate prefix', [
        'msacco_number' => $msaccoNumber,
        'error' => $e->getMessage()
      ]);
      throw $e;
    }

    return [
      'msacco_number' => $msaccoNumber,
      'email' => $email,
      'type' => $type,
      'name' => $kycResult['data']['name'],
      'address' => $kycResult['data']['address'] ?? null,
      'levels' => json_encode(['min' => $levels[0], 'max' => end($levels)]),
      'prefix' => $prefix,
    ];
  }

  private function askForMsaccoNumber(): string
  {
    return $this->askWithValidation(
      'Please enter the MSACCO number:',
      fn($value) => $this->isValidMsaccoNumber($value) && !$this->msaccoNumberExists($value),
      'Invalid MSACCO number or already exists.'
    );
  }

  private function askWithValidation(string $question, callable $validator, string $errorMessage): string
  {
    $attempts = 0;
    $maxAttempts = 3;

    do {
      $value = $this->ask($question);
      if ($validator($value)) {
        return $value;
      }
      $this->error($errorMessage);
      $attempts++;
    } while ($attempts < $maxAttempts);

    throw new Exception('Maximum validation attempts exceeded');
  }

  private function isValidMsaccoNumber($msaccoNumber): bool
  {
    $isValid = strlen($msaccoNumber) >= 8 && ctype_digit($msaccoNumber);

    if (!$isValid) {
      Log::warning('Invalid MSACCO number format', ['msacco_number' => $msaccoNumber]);
    }

    return $isValid;
  }

  private function msaccoNumberExists($msaccoNumber): bool
  {
    $exists = School::where('msacco_number', $msaccoNumber)->exists();

    if ($exists) {
      Log::warning('MSACCO number already exists', ['msacco_number' => $msaccoNumber]);
    }

    return $exists;
  }

  private function fetchAndVerifyKycData($msaccoNumber): array
  {
    $baseUrl = trim(config('services.api_base_url'));
    $url = rtrim($baseUrl, '/') . '/' . trim($msaccoNumber);

    $headers = [
      'Accept' => 'application/json',
      'Authorization' => 'Bearer ' . env('KYC_API_TOKEN', ''),
      'User-Agent' => 'School-Onboarding/1.0',
    ];

    Log::info('Initiating KYC API request', [
      'url' => $url,
      'msacco_number' => $msaccoNumber
    ]);

    $parsedUrl = parse_url($url);
    if (!$parsedUrl || empty($parsedUrl['scheme']) || empty($parsedUrl['host'])) {
      Log::error('Malformed KYC API URL', [
        'url' => $url,
        'parsed' => $parsedUrl
      ]);
      return [
        'success' => false,
        'message' => "Invalid KYC API URL configured for MSACCO number '$msaccoNumber': Missing scheme or host."
      ];
    }

    try {
      $startTime = microtime(true);
      $response = $this->client->get($url, ['headers' => $headers]);
      $duration = microtime(true) - $startTime;

      $statusCode = $response->getStatusCode();
      $responseBody = $response->getBody()->getContents();
      $responseData = json_decode($responseBody, true);


      if ($statusCode !== 200) {
        return [
          'success' => false,
          'message' => "API returned status {$statusCode}. Failed to retrieve KYC data for MSACCO number '$msaccoNumber'."
        ];
      }

      if (!isset($responseData['data']['name']) || empty(trim($responseData['data']['name']))) {
        Log::error('Invalid KYC response structure', [
          'msacco_number' => $msaccoNumber,
          'has_data' => isset($responseData['data']),
          'has_name' => isset($responseData['data']['name'])
        ]);
        return [
          'success' => false,
          'message' => "Invalid KYC data received for MSACCO number '$msaccoNumber': Name field missing or empty."
        ];
      }

      return [
        'success' => true,
        'data' => [
          'name' => trim($responseData['data']['name']),
          'address' => isset($responseData['data']['address']) ? trim($responseData['data']['address']) : null
        ]
      ];
    } catch (ClientException $e) {
      $statusCode = $e->getResponse() ? $e->getResponse()->getStatusCode() : 'unknown';
      $responseBody = $e->getResponse() ? $e->getResponse()->getBody()->getContents() : 'none';

      Log::error('KYC API request failed (ClientException)', [
        'msacco_number' => $msaccoNumber,
        'url' => $url,
        'status_code' => $statusCode,
        'response_body' => $responseBody,
        'error' => $e->getMessage()
      ]);

      if ($statusCode === 404) {
        return [
          'success' => false,
          'message' => "MSACCO number '$msaccoNumber' not found in the system. Please verify the number."
        ];
      }
      if ($statusCode === 401) {
        return [
          'success' => false,
          'message' => "Unauthorized access to KYC API for MSACCO number '$msaccoNumber'. Please check API token."
        ];
      }
      return [
        'success' => false,
        'message' => "Failed to connect to KYC API for MSACCO number '$msaccoNumber': HTTP {$statusCode}"
      ];
    } catch (Exception $e) {
      Log::error('KYC API request failed with unexpected error', [
        'msacco_number' => $msaccoNumber,
        'url' => $url,
        'error' => $e->getMessage(),
        'error_class' => get_class($e)
      ]);
      return [
        'success' => false,
        'message' => "An unexpected error occurred while fetching KYC data for MSACCO number '$msaccoNumber': " . $e->getMessage()
      ];
    }
  }

  private function askForEmail(): string
  {
    return $this->askWithValidation(
      'Please enter the school email address:',
      fn($value) => filter_var($value, FILTER_VALIDATE_EMAIL) && !School::where('email', $value)->exists(),
      'Invalid email format or already exists.'
    );
  }

  private function askForSchoolType(): string
  {
    return $this->choice('Select the school type:', $this->schoolTypes);
  }

  private function getLevelsForSchoolType(string $type): array
  {
    return $this->levelsByType[$type];
  }


  private function generateNextPrefix(): string
  {

    $existingPrefixes = School::orderBy('prefix')->pluck('prefix')->unique();
    $totalExisting = $existingPrefixes->count();

    $capacity = $this->calculatePrefixCapacity();

    if ($totalExisting >= $capacity) {
      throw new Exception("Prefix capacity exhausted. Maximum possible prefixes ({$capacity}) reached.");
    }

    for ($length = 1; $length <= $this->maxPrefixLength; $length++) {

      $prefix = $this->findAvailablePrefixOfLength($length, $existingPrefixes);
      if ($prefix !== null) {
        return $prefix;
      }
    }

    throw new Exception("Unable to generate prefix after checking all possibilities up to length {$this->maxPrefixLength}");
  }


  private function calculatePrefixCapacity(): int
  {
    $capacity = 0;
    $base = count($this->validChars);

    for ($length = 1; $length <= $this->maxPrefixLength; $length++) {
      $capacity += pow($base, $length);
    }

    return $capacity;
  }


  private function findAvailablePrefixOfLength(int $length, $existingPrefixes): ?string
  {
    $totalCombinations = pow(count($this->validChars), $length);

    for ($i = 0; $i < $totalCombinations; $i++) {
      $prefix = $this->numberToPrefixOfLength($i, $length);

      if (!$existingPrefixes->contains($prefix)) {
        Log::debug('Found available prefix', [
          'prefix' => $prefix,
          'combination_index' => $i,
          'length' => $length
        ]);
        return $prefix;
      }
    }

    return null;
  }


  private function numberToPrefixOfLength(int $number, int $length): string
  {
    $base = count($this->validChars);
    $prefix = '';

    for ($i = 0; $i < $length; $i++) {
      $prefix = $this->validChars[$number % $base] . $prefix;
      $number = intval($number / $base);
    }

    return $prefix;
  }

  private function displayReviewInfo(array $schoolData): void
  {
    $levelsArray = json_decode($schoolData['levels'], true);
    $this->table(
      ['School info', 'Values'],
      [
        ['MSACCO Number', $schoolData['msacco_number']],
        ['Email', $schoolData['email']],
        ['Type', $schoolData['type']],
        ['Name', $schoolData['name']],
        ['Address', $schoolData['address'] ?? 'N/A'],
        ['Levels', "Min: {$levelsArray['min']}, Max: {$levelsArray['max']}"],
        ['Prefix', $schoolData['prefix']],
      ]
    );
  }

  private function processSchoolCreation(array $schoolData): void
  {
    if ($this->option('dry-run')) {
      $this->info('DRY RUN: Would create school with data:');
      $this->displayReviewInfo($schoolData);
      return;
    }

    try {
      $this->createSchool($schoolData);
    } catch (Exception $e) {
      $this->handleOnboardingError($e);
      throw $e;
    }
  }


  private function createSchool(array $schoolData): void
  {
    $tempPassword = Str::random(12);
    $verifyToken = $this->generateUniqueVerifyToken();
    $expiration = Carbon::now()->addWeek();

    DB::beginTransaction();
    try {
      $school = $this->createSchoolRecord($schoolData);
      $defaultAdmin = $this->createDefaultAdminUser($school, $schoolData, $tempPassword);

      // Ensure the setup assistant role exists and has proper permissions before creating the assistant
      $this->ensureRoleExists('setup_assistant', 'web');
      $this->syncSetupAssistantPermissionsFromAdmin();

      $setupAssistant = SetupAssistantManager::createSetupAssistant($school, 14);

      $this->storeVerifyTokenInDatabase($school->id, $defaultAdmin->id, $verifyToken, $expiration);

      DB::commit();

      $this->seedDefaultDepartments($school);

      $this->sendOnboardingEmail($school, $tempPassword, $verifyToken, $expiration);

    } catch (Exception $e) {
      DB::rollBack();
      Log::error('School creation transaction failed', [
        'school_name' => $schoolData['name'],
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      throw $e;
    }
  }

  /**
   * Give the new school the usual departments for its type. Adds only what is
   * missing; a failure is logged and never stops onboarding.
   */
  private function seedDefaultDepartments(School $school): void
  {
    try {
      $added = app(DefaultDepartmentsSeeder::class)->apply($school);
      if ($added) {
        $this->info('Added departments: ' . implode(', ', $added));
      }
    } catch (\Throwable $e) {
      Log::warning('Default departments not seeded for new school', ['school_id' => $school->id, 'error' => $e->getMessage()]);
      $this->warn('Could not add default departments (run departments:seed-defaults --school=' . $school->id . ' later).');
    }
  }

  private function generateUniqueVerifyToken(): string
  {
    do {
      $token = Str::random(60);
      $hashedToken = hash('sha256', $token);
    } while (SetupToken::where('token', $hashedToken)->exists());

    return $token;
  }

  private function createSchoolRecord(array $schoolData): School
  {

    return School::create([
      'name' => $schoolData['name'],
      'email' => $schoolData['email'],
      'prefix' => $schoolData['prefix'],
      'address' => $schoolData['address'],
      'msacco_number' => $schoolData['msacco_number'],
      'type' => $schoolData['type'],
      'is_active' => 1,
      'levels' => $schoolData['levels'],
    ]);
  }

  private function createDefaultAdminUser(School $school, array $schoolData, string $tempPassword): User
  {

    $user = User::create([
      'name' => 'School Admin',
      'email' => $schoolData['email'],
      'password' => Hash::make($tempPassword),
      'role' => 'admin',
      'school_id' => $school->id,
      'email_verified_at' => null,
      'remember_token' => null,
      'created_at' => Carbon::now(),
      'updated_at' => Carbon::now(),
    ]);

    $user->assignRole('admin');
    return $user;
  }

  /**
   * Ensure a role exists for the given guard. Creates it if missing.
   */
  private function ensureRoleExists(string $roleName, string $guard = 'web'): Role
  {
    return Role::firstOrCreate([
      'name' => $roleName,
      'guard_name' => $guard,
    ]);
  }

  /**
   * Ensure the setup_assistant role mirrors the admin role's permissions.
   * This is safe because setup assistants are temporary and later deactivated.
   */
  private function syncSetupAssistantPermissionsFromAdmin(): void
  {
    $adminRole = Role::where('name', 'admin')->first();
    $setupRole = Role::where('name', 'setup_assistant')->first();
    if ($adminRole && $setupRole) {
      // Mirror all permissions from admin to setup assistant
      $setupRole->syncPermissions($adminRole->permissions);
    }
  }

  private function storeVerifyTokenInDatabase(int $schoolId, int $userId, string $verifyToken, Carbon $expiration): void
  {

    SetupToken::create([
      'token' => hash('sha256', $verifyToken),
      'user_id' => $userId,
      'school_id' => $schoolId,
      'expires_at' => $expiration,
    ]);
  }

  private function sendOnboardingEmail(School $school, string $tempPassword, string $verifyToken, Carbon $expiration): void
  {
    try {

      Mail::to($school->email)->send(new SchoolOnboardingMail(
        $school,
        $tempPassword,
        $verifyToken,
        $expiration->toFormattedDateString()
      ));

    } catch (Exception $e) {
      Log::error('Failed to send onboarding email', [
        'school_id' => $school->id,
        'email' => $school->email,
        'error' => $e->getMessage()
      ]);
      $this->warn('School created successfully but email sending failed: ' . $e->getMessage());
    }
  }

  private function handleOnboardingError(Exception $e): void
  {
    $this->error('An error occurred during the onboarding process: ' . $e->getMessage());
    Log::error('School onboarding failed', [
      'error' => $e->getMessage(),
      'trace' => $e->getTraceAsString()
    ]);
  }

  private function bulkOnboard(): void
  {

    $csvFilePath = $this->askForCsvFilePath();
    $csv = $this->readCsvFile($csvFilePath);

    $this->processBulkOnboarding($csv);
  }

  private function askForCsvFilePath(): string
  {
    return $this->askWithValidation(
      'Please enter the path to the CSV file:',
      fn($path) => file_exists($path) && is_readable($path),
      'Invalid CSV file path or file is not readable.'
    );
  }

  private function readCsvFile(string $csvFilePath): Reader
  {
    try {
      $csv = Reader::createFromPath($csvFilePath, 'r');
      $csv->setHeaderOffset(0);

      return $csv;
    } catch (Exception $e) {
      Log::error('Failed to read CSV file', [
        'file_path' => $csvFilePath,
        'error' => $e->getMessage()
      ]);
      throw new Exception("Failed to read CSV file: " . $e->getMessage());
    }
  }

  private function processBulkOnboarding(Reader $csv): void
  {
    $records = iterator_to_array($csv);
    $totalRecords = count($records);


    $bar = $this->output->createProgressBar($totalRecords);
    $bar->start();

    $successCount = 0;
    $errorCount = 0;
    $errors = [];

    foreach ($records as $index => $row) {
      try {
        $this->processSchoolRow($row, $index + 1);
        $successCount++;
        $this->info("\nSchool {$row['name']} onboarded successfully.");
      } catch (Exception $e) {
        $errorCount++;
        $errors[] = [
          'row' => $index + 1,
          'school' => $row['name'] ?? 'Unknown',
          'error' => $e->getMessage()
        ];
        $this->error("\nFailed to onboard school {$row['name']}: " . $e->getMessage());
      }
      $bar->advance();
    }

    $bar->finish();


    $this->info("\n\nBulk onboarding completed!");
    $this->info("Successfully onboarded: {$successCount} schools");
    if ($errorCount > 0) {
      $this->error("Failed to onboard: {$errorCount} schools");
    }
  }

  private function processSchoolRow(array $row, int $rowNumber): void
  {
    try {
      $schoolData = $this->prepareSchoolData($row);
      if ($this->option('dry-run')) {
        $this->info("DRY RUN: Would process row {$rowNumber} - {$row['name']}");
        return;
      }
      $this->createSchool($schoolData);
    } catch (Exception $e) {
      Log::error('Failed to process CSV row', [
        'row_number' => $rowNumber,
        'school_name' => $row['name'] ?? 'Unknown',
        'error' => $e->getMessage()
      ]);
      throw $e;
    }
  }

  private function prepareSchoolData(array $row): array
  {
    $requiredFields = ['msacco_number', 'email', 'school_type', 'name'];
    foreach ($requiredFields as $field) {
      if (empty($row[$field])) {
        throw new Exception("Missing required field: {$field}");
      }
    }

    $type = $row['school_type'];
    if (!in_array($type, $this->schoolTypes)) {
      throw new Exception("Invalid school type: {$type}");
    }

    $levels = $this->levelsByType[$type] ?? [];
    if (empty($levels)) {
      throw new Exception("No levels defined for school type: {$type}");
    }

    $prefix = $this->generateNextPrefix();

    return [
      'msacco_number' => trim($row['msacco_number']),
      'email' => trim($row['email']),
      'type' => $type,
      'name' => trim($row['name']),
      'address' => isset($row['address']) ? trim($row['address']) : null,
      'levels' => json_encode(['min' => $levels[0], 'max' => end($levels)]),
      'prefix' => $prefix,
    ];
  }
}
