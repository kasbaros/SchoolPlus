<?php

namespace App\Services\teachers;

use App\Models\Department;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;

class TeacherStatisticsService
{


  public function calculateTeacherStatistics(?int $schoolId = null): array
  {
    $query = Teacher::query();

    if ($schoolId) {
      $query->where('school_id', $schoolId);
    }

    $totalTeachers = $query->count();
    $maleTeachers = $query->clone()->where('gender', 'male')->count();
    $femaleTeachers = $query->clone()->where('gender', 'female')->count();

    $activeTeachers = $query->clone()->where('status', 'active')->count();
    $inactiveTeachers = $query->clone()->where('status', 'inactive')->count();

    $malePercentage = $totalTeachers > 0 ? round(($maleTeachers / $totalTeachers) * 100) : 0;
    $femalePercentage = $totalTeachers > 0 ? round(($femaleTeachers / $totalTeachers) * 100) : 0;

    $activePercentage = $totalTeachers > 0 ? round(($activeTeachers / $totalTeachers) * 100) : 0;
    $inactivePercentage = $totalTeachers > 0 ? round(($inactiveTeachers / $totalTeachers) * 100) : 0;

    return compact(
      'totalTeachers',
      'maleTeachers',
      'femaleTeachers',
      'malePercentage',
      'femalePercentage',
      'activeTeachers',
      'inactiveTeachers',
      'activePercentage',
      'inactivePercentage'
    );
  }



  public function getDepartmentDistribution(?int $schoolId = null): array
  {
    $query = Teacher::query()
      ->select('department_id', DB::raw('count(*) as total'))
      ->groupBy('department_id');

    if ($schoolId) {
      $query->where('school_id', $schoolId);
    }

    $departmentCounts = $query->get();

    // Only get departments from the same school as the teachers
    // Use Department model to leverage global scope
    $departments = Department::pluck('name', 'id')->toArray();

    $distribution = [];
    foreach ($departmentCounts as $count) {
      $departmentName = $departments[$count->department_id] ?? 'No Department';
      $distribution[$departmentName] = $count->total;
    }

    return $distribution;
  }



  public function getQualificationDistribution(?int $schoolId = null): array
  {
    $query = Teacher::query()
      ->select('qualification', DB::raw('count(*) as total'))
      ->whereNotNull('qualification')
      ->groupBy('qualification');

    if ($schoolId) {
      $query->where('school_id', $schoolId);
    }

    return $query->get()->pluck('total', 'qualification')->toArray();
  }



  public function getExperienceLevels(?int $schoolId = null): array
  {
    $currentYear = now()->year;

    $query = Teacher::query()
      ->whereNotNull('hire_date')
      ->select(
        DB::raw('YEAR(hire_date) as hire_year'),
        DB::raw('count(*) as total')
      )
      ->groupBy('hire_year')
      ->orderBy('hire_year');

    if ($schoolId) {
      $query->where('school_id', $schoolId);
    }

    $hireYearData = $query->get();

    $experienceLevels = [
      'New (0-2 years)' => 0,
      'Junior (3-5 years)' => 0,
      'Mid-level (6-10 years)' => 0,
      'Senior (10+ years)' => 0
    ];

    foreach ($hireYearData as $data) {
      $yearsExperience = $currentYear - $data->hire_year;

      if ($yearsExperience <= 2) {
        $experienceLevels['New (0-2 years)'] += $data->total;
      } elseif ($yearsExperience <= 5) {
        $experienceLevels['Junior (3-5 years)'] += $data->total;
      } elseif ($yearsExperience <= 10) {
        $experienceLevels['Mid-level (6-10 years)'] += $data->total;
      } else {
        $experienceLevels['Senior (10+ years)'] += $data->total;
      }
    }

    return $experienceLevels;
  }



  public function getSpecializationCategories(?int $schoolId = null): array
  {
    $query = Teacher::query()
      ->whereNotNull('subject_specialization')
      ->select('subject_specialization');

    if ($schoolId) {
      $query->where('school_id', $schoolId);
    }

    $specializations = $query->get()->pluck('subject_specialization');

    $categories = [
      'STEM' => [
        'math', 'mathematics', 'science', 'physics', 'chemistry', 'biology',
        'computer', 'technology', 'engineering', 'ict'
      ],
      'Humanities' => [
        'history', 'geography', 'social', 'philosophy', 'psychology',
        'sociology', 'religious', 'ethics'
      ],
      'Languages' => [
        'english', 'language', 'literature', 'french', 'spanish', 'german',
        'chinese', 'swahili', 'arabic', 'latin', 'luganda'
      ],
      'Arts' => [
        'art', 'music', 'drama', 'theatre', 'dance', 'visual', 'creative'
      ],
      'Other' => []
    ];

    $categoryCounts = array_fill_keys(array_keys($categories), 0);

    foreach ($specializations as $specialization) {
      $spec = strtolower($specialization);
      $matched = false;

      foreach ($categories as $category => $keywords) {
        if ($category === 'Other') continue;

        foreach ($keywords as $keyword) {
          if (strpos($spec, $keyword) !== false) {
            $categoryCounts[$category]++;
            $matched = true;
            break;
          }
        }

        if ($matched) break;
      }

      if (!$matched) {
        $categoryCounts['Other']++;
      }
    }

    return array_filter($categoryCounts);
  }
}
