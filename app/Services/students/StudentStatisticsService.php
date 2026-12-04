<?php

namespace App\Services\students;

use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StudentStatisticsService
{
  public function getGenderLevelRatio($schoolId): Collection
  {
    $cacheKey = "gender_level_ratio_{$schoolId}";

    return Cache::remember($cacheKey, now()->addHours(1), function () use ($schoolId) {
      return DB::table('students')
        ->join('classes', 'students.class_id', '=', 'classes.id')
        ->select('classes.level', 'students.gender', DB::raw('count(*) as total'))
        ->where('students.school_id', $schoolId)
        ->where('students.deactivated', 0)
        ->groupBy('classes.level', 'students.gender')
        ->get();
    });
  }

  public function calculateSimpleStudentsCountsAndPercentages($schoolId): array
  {
    $cacheKey = "student_statistics_{$schoolId}";

    return Cache::remember($cacheKey, now()->addHours(1), function () use ($schoolId) {
      $newStudents = DB::table('students')
        ->where('school_id', $schoolId)
        ->where('created_at', '>', now()->subMonths(6))
        ->where('deactivated', 0)
        ->count();

      $studentsQuery = DB::table('students')
        ->where('school_id', $schoolId)
        ->where('deactivated', 0);

      $maleStudents = (clone $studentsQuery)
        ->whereRaw('LOWER(gender) = ?', ['male'])
        ->count();
      $femaleStudents = (clone $studentsQuery)
        ->whereRaw('LOWER(gender) = ?', ['female'])
        ->count();

      $totalStudents = $maleStudents + $femaleStudents;
      $malePercentage = $totalStudents ? round(($maleStudents / $totalStudents) * 100, 2) : 0;
      $femalePercentage = $totalStudents ? round(($femaleStudents / $totalStudents) * 100, 2) : 0;

      return compact(
        'newStudents',
        'totalStudents',
        'maleStudents',
        'femaleStudents',
        'malePercentage',
        'femalePercentage'
      );
    });
  }


  public function alumniInactiveStudents(): int
  {
    return Student::where('alumni', '1')
      ->whereNotNull('deactivated')
      ->count();
  }

  public function getNewVsContinuingStudents($schoolId): array
  {
    $cacheKey = "new_vs_continuing_students_{$schoolId}";

    return Cache::remember($cacheKey, now()->addHours(1), function () use ($schoolId) {
      $newStudents = DB::table('students')
        ->where('school_id', $schoolId)
        ->where('new_continuing', 'new')
        ->where('deactivated', 0)
        ->count();

      $continuingStudents = DB::table('students')
        ->where('school_id', $schoolId)
        ->where('new_continuing', 'continuing')
        ->where('deactivated', 0)
        ->count();

      $totalStudents = $newStudents + $continuingStudents;
      $newPercentage = $totalStudents ? round(($newStudents / $totalStudents) * 100, 2) : 0;
      $continuingPercentage = $totalStudents ? round(($continuingStudents / $totalStudents) * 100, 2) : 0;

      return compact(
        'newStudents',
        'continuingStudents',
        'totalStudents',
        'newPercentage',
        'continuingPercentage'
      );
    });
  }

  public function getTermWiseEnrollment($schoolId): Collection
  {
    $cacheKey = "term_wise_enrollment_{$schoolId}";

    return Cache::remember($cacheKey, now()->addHours(1), function () use ($schoolId) {
      return DB::table('students')
        ->join('terms', 'students.current_term_id', '=', 'terms.id')
        ->select('terms.type as term_name', DB::raw('count(*) as total'))
        ->where('students.school_id', $schoolId)
        ->where('students.deactivated', 0)
        ->groupBy('terms.type')
        ->get();
    });
  }


}
