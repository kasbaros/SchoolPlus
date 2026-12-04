<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBulkFeePayments;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkFeePaymentController extends Controller
{


  public function store(Request $request): RedirectResponse
  {
    $this->authorize('can_upload_bulk_payments');

    $validator = Validator::make($request->all(), [
      'payment_file' => 'required|file|mimes:csv,txt',
      'payment_date' => 'required|date',
      'narration' => 'required|string|max:255',
    ]);

    if ($validator->fails()) {
      return redirect()->back()
        ->withErrors($validator)
        ->withInput()
        ->with('error', 'There was a problem with your submission. Please check the form and try again.');
    }

    $validated = $validator->validated();

    $file = $validated['payment_file'];

    // Read file content directly into memory instead of storing to disk
    $fileContent = file_get_contents($file->getRealPath());

    ProcessBulkFeePayments::dispatch(
      $fileContent,
      $validated['payment_date'],
      $validated['narration'],
      auth()->user()
    );

    return redirect()->route('fees.index')
      ->with('success', 'File uploaded successfully! Payments are being processed in the background. You will be notified upon completion.');
  }



  public function downloadTemplate(Request $request): StreamedResponse
  {
    $this->authorize('can_upload_bulk_payments');

    $request->validate([
      'levels' => 'nullable|array',
      'levels.*' => 'integer|exists:classes,level',
    ]);

    $levels = $request->input('levels', []);

    $headers = [
      "Content-type" => "text/csv",
      "Content-Disposition" => "attachment; filename=bulk_payments_template.csv",
      "Pragma" => "no-cache",
      "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
      "Expires" => "0"
    ];

    $columns = ['student_code', 'surname', 'first_name', 'amount_paid'];

    $studentsQuery = Student::query()
      ->where('school_id', auth()->user()->school_id)
      ->where('deactivated', 0)
      ->where('alumni', 0);

    if (!empty($levels)) {
      $studentsQuery->whereHas('class', function ($query) use ($levels) {
        $query->whereIn('level', $levels);
      });
    }

    $students = $studentsQuery->orderBy('surname')->orderBy('first_name')->get();

    $callback = function () use ($columns, $students) {
      $file = fopen('php://output', 'w');
      fputcsv($file, $columns);

      foreach ($students as $student) {
        fputcsv($file, [
          $student->student_code,
          $student->surname,
          $student->first_name,
          ''
        ]);
      }

      fclose($file);
    };

    return Response::stream($callback, 200, $headers);
  }
}
