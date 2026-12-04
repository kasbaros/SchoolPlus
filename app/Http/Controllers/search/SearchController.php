<?php

namespace App\Http\Controllers\search;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\Fees;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{
  public function search(Request $request)
  {
    $query = $request->input('query');

    $user = Auth::user();

    $students = Student::where('first_name', 'like', "%$query%")
      ->orWhere('surname', 'like', "%$query%")
      ->orWhere('student_code', 'like', "%$query%")
      ->orWhere('legacy_code', 'like', "%$query%")
      ->select('id', 'first_name', 'surname', 'student_code', 'legacy_code')
      ->limit(5)
      ->get();

    $classes = Classes::where('name', 'like', "%$query%")
      ->select('id', 'name')
      ->limit(5)
      ->get();

    $terms = Term::where('type', 'like', "%$query%")
      ->select('id', 'type')
      ->limit(5)
      ->get();

    $fees = Fees::where('amount_paid', 'like', "%$query%")
      ->select('id', 'amount_paid')
      ->limit(5)
      ->get();

    return response()->json([
      'user' => $user,
      'students' => $students,
      'classes' => $classes,
      'terms' => $terms,
      'fees' => $fees,
    ]);
  }
}
