<?php

namespace App\Services\departments;

use App\Models\Department;
use Illuminate\Support\Facades\DB;

class DepartmentStatisticsService
{


  public function calculateDepartmentStatistics(int $schoolId): array
  {
    $total = Department::where('school_id', $schoolId)->count();
    $active = Department::where('school_id', $schoolId)->where('is_active', true)->count();
    $withHod = Department::where('school_id', $schoolId)->whereNotNull('head_of_department_id')->count();

    return [
      'total_departments' => $total,
      'active_departments' => $active,
      'inactive_departments' => $total - $active,
      'departments_with_hod' => $withHod,
    ];
  }


  public function getDepartmentSizeDistribution(int $schoolId): array
  {
    return DB::table('departments as d')
      ->leftJoin('department_teacher as dt', 'd.id', '=', 'dt.department_id')
      ->where('d.school_id', $schoolId)
      ->where('dt.is_active', 1)
      ->groupBy('d.id', 'd.name')
      ->select('d.name', DB::raw('COUNT(dt.teacher_id) as teacher_count'))
      ->get()
      ->pluck('teacher_count', 'name')
      ->toArray();
  }


  public function getDepartmentActivityMetrics(int $schoolId): array
  {
    $startOfYear = now()->startOfYear();

    return [
      'new_departments' => Department::where('school_id', $schoolId)
        ->where('created_at', '>=', $startOfYear)
        ->count(),
      'teacher_assignments' => DB::table('department_teacher')
        ->join('departments', 'departments.id', '=', 'department_teacher.department_id')
        ->where('departments.school_id', $schoolId)
        ->where('department_teacher.joined_at', '>=', $startOfYear)
        ->count(),
    ];
  }


  public function getPositionDistribution(int $schoolId): array
  {
    return DB::table('department_teacher as dt')
      ->join('departments as d', 'd.id', '=', 'dt.department_id')
      ->where('d.school_id', $schoolId)
      ->where('dt.is_active', 1)
      ->whereNotNull('dt.position')
      ->groupBy('dt.position')
      ->select('dt.position', DB::raw('COUNT(*) as count'))
      ->get()
      ->pluck('count', 'position')
      ->toArray();
  }


  public function getDepartmentGrowthTrends(int $schoolId): array
  {
    return DB::table('departments')
      ->where('school_id', $schoolId)
      ->whereYear('created_at', '=', now()->year)
      ->selectRaw('MONTH(created_at) as month, COUNT(*) as count')
      ->groupBy('month')
      ->orderBy('month')
      ->pluck('count', 'month')
      ->toArray();
  }
}
