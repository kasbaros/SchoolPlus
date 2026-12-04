<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\FeesStructure;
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

  public function index(): View|\Illuminate\Foundation\Application|Factory|RedirectResponse|Application
  {
    $school = Auth::user()->school;
    if (!$school) {
      return redirect()->route('home')->with('error', 'No associated school found.');
    }

    $students = $school->students()->paginate(15);
    $classes = Classes::where('school_id', $school->id)->get();
    $areFeesStructuresSet = $this->studentService->areFeesStructuresSet($school);

    return view('content.students.bulk.index', compact('students', 'classes', 'school', 'areFeesStructuresSet'));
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
