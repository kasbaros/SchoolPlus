<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\FeesStructure;
use App\Models\StudentImport;
use App\Services\students\StudentImportService;
use App\Services\students\StudentService;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;


class BulkStudentsController extends Controller
{
  protected $studentService;

  public function __construct(StudentService $studentService)
  {
    $this->studentService = $studentService;
  }

  public function index(Request $request): View|\Illuminate\Foundation\Application|Factory|RedirectResponse|Application
  {
    $school = Auth::user()->school;
    if (!$school) {
      return redirect()->route('home')->with('error', 'No associated school found.');
    }

    $import = app(StudentImportService::class);
    $areFeesStructuresSet = $this->studentService->areFeesStructuresSet($school);
    $termId = $this->studentService->getCurrentTermId($school->id);
    $term = $termId ? \App\Models\Term::withoutGlobalScopes()->find($termId) : null;

    return view('content.students.bulk.index', [
      'school' => $school,
      'areFeesStructuresSet' => $areFeesStructuresSet,
      'classOptions' => $import->classOptions($school),
      'history' => $import->history($school),
      'term' => $term,
      'fields' => collect(StudentImportService::FIELDS)->map(fn ($f) => $f[0])->all(),
      'updatable' => StudentImportService::UPDATABLE,
      'types' => StudentImportService::TYPES,
      'startMode' => $request->query('mode') === 'update' ? 'update' : 'add',
    ]);
  }

  /** Read a CSV or Excel file and suggest which column is which. */
  public function read(Request $request, StudentImportService $import): JsonResponse
  {
    $request->validate([
      'file' => 'required|file|max:10240|mimes:csv,txt,xlsx,xls,ods',
      'mode' => 'required|in:add,update',
    ], ['file.mimes' => 'Choose a CSV or Excel file (.csv, .xlsx, .xls).', 'file.max' => 'The file is larger than 10 MB.']);

    try {
      return response()->json($import->read($request->file('file'), $request->input('mode')));
    } catch (\RuntimeException $e) {
      return response()->json(['message' => $e->getMessage()], 422);
    }
  }

  /** Check mapped rows; called again after every edit on the page. */
  public function check(Request $request, StudentImportService $import): JsonResponse
  {
    $data = $this->rowsInput($request);

    return response()->json(['rows' => $import->check(Auth::user()->school, $data['mode'], $data['rows'])]);
  }

  /** Save the rows that pass; the rest come back to be fixed. */
  public function save(Request $request, StudentImportService $import): JsonResponse
  {
    $data = $this->rowsInput($request);
    $school = Auth::user()->school;
    try {
      $result = $import->save($school, (int) Auth::id(), $data['mode'], $data['rows'], $request->input('file_name'));
    } catch (\RuntimeException $e) {
      return response()->json(['message' => $e->getMessage()], 422);
    } catch (\Throwable $e) {
      Log::error('Student import failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
      return response()->json(['message' => 'Nothing was saved: the import hit an error. Try again, or contact support if it keeps happening.'], 500);
    }

    return response()->json([
      'rows' => $result['checked'],
      'counts' => $result['counts'],
      'import_id' => $result['import']?->id,
      'history' => $import->history($school),
    ]);
  }

  public function undo(StudentImport $studentImport, StudentImportService $import): JsonResponse
  {
    $school = Auth::user()->school;
    abort_unless((int) $studentImport->school_id === (int) $school->id, 404);
    try {
      $done = $import->undo($studentImport, (int) Auth::id());
    } catch (\RuntimeException $e) {
      return response()->json(['message' => $e->getMessage()], 422);
    }
    $what = $studentImport->mode === 'add'
      ? $done['count'] . ' student' . ($done['count'] === 1 ? '' : 's') . ' removed and their opening charges cancelled.'
      : $done['count'] . ' student' . ($done['count'] === 1 ? '' : 's') . ' put back as they were.' . ($done['kept'] ? ' ' . $done['kept'] . ' detail' . ($done['kept'] === 1 ? ' was' : 's were') . ' changed again since, so kept.' : '');

    return response()->json(['message' => 'Import undone. ' . $what, 'history' => $import->history($school)]);
  }

  /** Current students as an Excel sheet, to correct and import in update mode. */
  public function updateSheet(Request $request, StudentImportService $import)
  {
    $school = Auth::user()->school;
    $classId = $request->integer('class') ?: null;
    $path = $import->updateSheet($school, $classId);

    return response()->download($path, 'students-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
  }

  private function rowsInput(Request $request): array
  {
    $data = $request->validate([
      'mode' => 'required|in:add,update',
      'rows' => 'present|array|max:3000',
      'rows.*.line' => 'required|integer',
      'rows.*.values' => 'present|array',
    ]);
    $keys = array_keys(StudentImportService::FIELDS);
    $data['rows'] = array_map(fn ($r) => [
      'line' => (int) $r['line'],
      'values' => array_map(fn ($v) => mb_substr((string) ($v ?? ''), 0, 500), array_intersect_key($r['values'] ?? [], array_flip($keys))),
    ], $data['rows']);
    // Rows with nothing in any matched column (such as the template's reference rows) are not students.
    $data['rows'] = array_values(array_filter($data['rows'], fn ($r) => count(array_filter($r['values'], fn ($v) => trim($v) !== '')) > 0));

    return $data;
  }

  public function bulkUpload(Request $request)
  {
    Log::debug('bulkUpload method called in BulkStudentsController.');

    if (!$request->hasFile('file')) {
      Log::error('No file found in the request.');
      return redirect()->route('bulk-students.index')->with('error', 'No file found in the request.');
    }

    $validator = Validator::make($request->all(), ['file' => 'required|mimes:csv,txt']);
    if ($validator->fails()) {
      Log::error('Validation failed:', ['errors' => $validator->errors()->toArray()]);
      return redirect()->route('bulk-students.index')->withErrors($validator)->with('error', 'Validation failed.');
    }

    $file = $request->file('file');
    if (!$file->isValid()) {
      Log::error('Invalid file upload. File is not valid.');
      return redirect()->route('bulk-students.index')->with('error', 'Invalid file upload.');
    }

    $school = Auth::user()->school;
    if (!$school) {
      Log::error('No associated school found for the user.');
      return redirect()->route('bulk-students.index')->with('error', 'No associated school found.');
    }

    try {
      $data = $this->studentService->parseBulkUpload($school, $file);
      $result = $this->studentService->handleBulkUpload($school, ['students' => $data]);

      $errors = $result['errors'] ?? [];
      $duplicates = $result['duplicates'] ?? [];
      if ($duplicates) {
        Log::warning('Duplicates found during bulk upload: ' . count($duplicates));
      }
      if ($errors) {
        Log::error('Errors found during bulk upload: ' . count($errors), ['errors' => $errors]);
      }

      // Each failed or skipped row, with its reason, for the "Show failed rows" list.
      $rows = [];
      foreach ($errors as $err) {
        $rows[] = is_array($err) ? ['name' => (string) ($err['student'] ?? $err['row'] ?? 'Row'), 'reason' => (string) ($err['error'] ?? $err['reason'] ?? json_encode($err))] : (string) $err;
      }
      foreach ($duplicates as $dup) {
        $name = $dup['student'] ?? trim(($dup['new']['first_name'] ?? '') . ' ' . ($dup['new']['surname'] ?? $dup['new']['last_name'] ?? ''));
        $rows[] = ['name' => $name ?: 'Duplicate row', 'reason' => $dup['reason'] ?? 'Already in the system, skipped'];
      }

      Log::info("Bulk upload processed {$result['processed_count']} records.");

      return redirect()->route('students.index')->with('bulk_result', [
        'title' => 'Student upload',
        'done' => (int) $result['processed_count'],
        'failed' => count($errors),
        'skipped' => count($duplicates),
        'rows' => $rows,
      ]);
    } catch (Exception $e) {
      Log::error('Error while handling bulk upload:', ['message' => $e->getMessage(), 'stack' => $e->getTraceAsString()]);

      return redirect()->route('bulk-students.index')->with('error', $e->getMessage());
    }
  }

  public function getFeesStructureByClassId($classId): JsonResponse
  {
    $school = Auth::user()->school;
    if (!$school) {
      return response()->json(['error' => 'No associated school found.'], 403);
    }

    $feeStructure = FeesStructure::where('school_id', $school->id)->where('class_id', $classId)->first();

    if (!$feeStructure) {
      return response()->json(['error' => 'No fee structure found for the given class.'], 404);
    }

    return response()->json(['amount' => $feeStructure->amount]);
  }
}
