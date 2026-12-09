<?php

namespace App\Http\Controllers\search;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Fees;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The navbar's universal search. Returns display-ready rows (title, meta line,
 * link) per group so the dropdown only has to draw them. Every query is
 * school-scoped by the models' SchoolScope.
 */
class SearchController extends Controller
{
  public function search(Request $request): JsonResponse
  {
    $query = trim((string) $request->input('query'));
    $empty = ['students' => [], 'classes' => [], 'terms' => [], 'fees' => []];
    if (mb_strlen($query) < 2) {
      return response()->json($empty);
    }

    $like = '%' . addcslashes($query, '%_\\') . '%';
    $user = Auth::user();
    // The models' SchoolScope reads the school from the session; say it outright too.
    $schoolId = (int) $user->school_id;

    $students = Student::with('class:id,name,level')
      ->where('students.school_id', $schoolId)
      ->where(function ($q) use ($like) {
        $q->where('first_name', 'like', $like)
          ->orWhere('surname', 'like', $like)
          ->orWhere('other_names', 'like', $like)
          ->orWhere('student_code', 'like', $like)
          ->orWhere('legacy_code', 'like', $like)
          ->orWhereRaw("CONCAT_WS(' ', first_name, surname) LIKE ?", [$like])
          ->orWhereRaw("CONCAT_WS(' ', surname, first_name) LIKE ?", [$like]);
      })
      ->select('id', 'first_name', 'surname', 'other_names', 'student_code', 'legacy_code', 'class_id', 'fees_balance', 'deactivated', 'alumni')
      ->orderBy('deactivated')
      ->orderBy('surname')
      ->limit(6)
      ->get()
      ->map(function (Student $s) {
        $balance = (float) $s->fees_balance;
        return [
          'title' => trim(preg_replace('/\s+/', ' ', "{$s->first_name} {$s->other_names} {$s->surname}")),
          'code' => $s->student_code ?: $s->legacy_code,
          'meta' => $s->class?->display_name,
          'balance' => $s->deactivated ? null : $balance,
          'status' => $s->deactivated ? ($s->alumni ? 'Completed' : 'Left') : null,
          'url' => route('students.show', $s->id),
        ];
      });

    // "P5", "S2 Winners": people search by level as often as by stream name.
    $classes = Classes::select('id', 'name', 'level')
      ->where('classes.school_id', $schoolId)
      ->where(function ($q) use ($like, $query) {
        $q->where('name', 'like', $like);
        $wanted = strtolower(str_replace([' ', '.'], '', $query));
        foreach (range(1, 20) as $level) {
          $label = strtolower(str_replace([' ', '.'], '', (new Classes(['level' => $level]))->level_name));
          if ($wanted !== '' && $label !== 'unknown' && str_starts_with($label, $wanted)) {
            $q->orWhere('level', $level);
          }
        }
      })
      ->withCount(['students' => fn ($q) => $q->where('deactivated', 0)])
      ->orderBy('level')->orderBy('name')
      ->limit(5)
      ->get()
      ->map(fn (Classes $c) => [
        'title' => $c->display_name,
        'meta' => $c->students_count . ' ' . ($c->students_count === 1 ? 'student' : 'students'),
        'url' => route('classes.show', $c->id),
      ]);

    $terms = Term::where('terms.school_id', $schoolId)->where(function ($q) use ($like) {
        $q->where('type', 'like', $like)
          ->orWhere('academic_year', 'like', $like)
          ->orWhereRaw("CONCAT_WS(' ', type, academic_year) LIKE ?", [$like]);
      })
      ->select('id', 'type', 'academic_year', 'start_date', 'end_date', 'is_current')
      ->orderByDesc('start_date')
      ->limit(5)
      ->get()
      ->map(fn (Term $t) => [
        'title' => trim("{$t->type} {$t->academic_year}"),
        'meta' => $t->start_date && $t->end_date
          ? $t->start_date->format('j M') . ' – ' . $t->end_date->format('j M Y')
          : null,
        'status' => $t->is_current ? 'Current' : null,
        'url' => route('terms.index'),
      ]);

    // Fee records are only worth matching on an amount someone typed.
    $fees = collect();
    $amount = str_replace([',', ' '], '', $query);
    // Five digits or more, so a year like 2027 is not read as an amount.
    if (ctype_digit($amount) && strlen($amount) >= 5 && $user?->can('view student statements')) {
      $fees = Fees::with(['student:id,first_name,surname,student_code', 'term:id,type,academic_year'])
        ->where('fees.school_id', $schoolId)
        ->where(fn ($q) => $q->where('amount_paid', 'like', $amount . '%')->orWhere('amount_due', 'like', $amount . '%'))
        ->whereHas('student')
        ->latest('updated_at')
        ->limit(5)
        ->get()
        ->map(fn (Fees $f) => [
          'title' => trim($f->student->first_name . ' ' . $f->student->surname),
          'code' => $f->student->student_code,
          'meta' => trim(($f->term?->type ?? '') . ' ' . ($f->term?->academic_year ?? '')),
          'paid' => (float) $f->amount_paid,
          'due' => (float) $f->amount_due,
          'url' => route('students.statements', $f->student_id),
        ]);
    }

    return response()->json([
      'students' => $students,
      'classes' => $classes,
      'terms' => $terms,
      'fees' => $fees,
    ]);
  }
}
