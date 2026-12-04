<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendancePlan;
use App\Models\Student;
use Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentSearchController extends Controller
{


  public function search(Request $request): JsonResponse
  {
    $query = $request->get('q', '');
    $page = $request->get('page', 1);
    $limit = 10;

    if (strlen($query) < 2) {
      return response()->json([
        'students' => [],
        'pagination' => [
          'more' => false
        ]
      ]);
    }

    $school = Auth::user()->school;

    $students = Student::where('school_id', $school->id)
      ->where(function ($q) use ($query) {
        $q->where('first_name', 'like', "%{$query}%")
          ->orWhere('surname', 'like', "%{$query}%")
          ->orWhere('student_code', 'like', "%{$query}%")
          ->orWhere('legacy_code', 'like', "%{$query}%")
          // Full-name searches such as "Enid Akank", in either order.
          ->orWhereRaw("CONCAT_WS(' ', first_name, surname) LIKE ?", ["%{$query}%"])
          ->orWhereRaw("CONCAT_WS(' ', surname, first_name) LIKE ?", ["%{$query}%"]);
      })
      ->with(['class'])
      ->orderBy('first_name')
      ->limit($limit + 1)
      ->offset(($page - 1) * $limit)
      ->get();

    $hasMore = $students->count() > $limit;
    if ($hasMore) {
      $students = $students->slice(0, $limit)->values();
    }

    // Attendance helpers for the plan picker: rate over the last 30 days and whether a plan is already running.
    $ids = $students->pluck('id')->all();
    $rates = [];
    $withPlan = [];
    if ($ids) {
      $rates = DB::table('attendance')
        ->where('school_id', $school->id)
        ->whereIn('student_id', $ids)
        ->whereNull('deleted_at')
        ->where('date', '>=', now()->subDays(30)->toDateString())
        ->groupBy('student_id')
        ->selectRaw("student_id, COUNT(*) as total, SUM(status IN ('present','late')) as attended")
        ->get()
        ->mapWithKeys(fn ($r) => [$r->student_id => $r->total ? round($r->attended / $r->total * 100, 1) : null])
        ->all();

      $withPlan = AttendancePlan::where('school_id', $school->id)
        ->whereIn('student_id', $ids)
        ->where('status', 'active')
        ->pluck('student_id')
        ->flip()
        ->all();
    }

    $students->each(function ($s) use ($rates, $withPlan) {
      $s->setAttribute('current_attendance_rate', $rates[$s->id] ?? null);
      $s->setAttribute('has_active_plan', isset($withPlan[$s->id]));
    });

    return response()->json([
      'students' => $students,
      'pagination' => [
        'more' => $hasMore
      ]
    ]);
  }
}
