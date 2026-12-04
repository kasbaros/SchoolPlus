<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Demotion;
use App\Models\Student;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DemotionController extends Controller
{
  public function demoteStudent(Request $request, $studentId): RedirectResponse
  {
    Log::info('Demotion process triggered', ['studentId' => $studentId]);

    try {
      $request->validate([
        'from_class_id' => 'required|exists:classes,id',
        'to_class_id' => 'nullable|exists:classes,id',
        'reason' => 'required|in:Academic Performance,Behavioural Issues,Parental Request,Health Reasons,Other',
        'notes' => $request->reason === 'Other' ? 'required|string|max:1000' : 'nullable|string|max:1000',
      ]);

      Log::info('Request validated successfully', ['request' => $request->all()]);

      $student = Student::findOrFail($studentId);
      Log::info('Student fetched successfully', ['student' => $student->toArray()]);

      $fromClassId = $request->from_class_id;
      $toClassId = $request->to_class_id ?? $fromClassId;

      Log::info('Demotion details prepared', [
        'from_class_id' => $fromClassId,
        'to_class_id' => $toClassId,
      ]);

      DB::transaction(function () use ($student, $fromClassId, $toClassId, $request) {
        $demotion = Demotion::create([
          'student_id' => $student->id,
          'from_class_id' => $fromClassId,
          'to_class_id' => $toClassId,
          'school_id' => $student->school_id,
          'reason' => $request->reason,
          'status' => 'demoted',
          'demoted_at' => now(),
          'academic_year' => now()->year,
          'issued_by' => auth()->id(),
          'notes' => $request->notes,
        ]);

        Log::info('Demotion record created', ['demotion' => $demotion]);

        $student->update(['class_id' => $toClassId]);
        Log::info('Student updated with new class ID', ['to_class_id' => $toClassId]);
      });

      return redirect()->back()->with('success', 'Student has been demoted successfully.');
    } catch (Exception $e) {
      Log::error('Error during demotion process', ['error' => $e->getMessage()]);
      return redirect()->back()->with('error', 'Something went wrong. Please try again.');
    }
  }

}
