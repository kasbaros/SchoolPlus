<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\Controller;
use App\Services\dashboard\AttendanceMetricsService;
use App\Services\dashboard\FinancialMetricsService;
use App\Services\dashboard\StudentMetricsService;
use App\Services\departments\DepartmentStatisticsService;
use App\Services\students\StudentStatisticsService;
use App\Services\teachers\TeacherStatisticsService;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends Controller
{
  protected StudentMetricsService $studentMetrics;
  protected StudentStatisticsService $studentStatistics;
  protected AttendanceMetricsService $attendanceMetrics;
  protected TeacherStatisticsService $teacherStatistics;
  protected DepartmentStatisticsService $departmentStatistics;
  protected FinancialMetricsService $financialMetrics;


  public function __construct(
    StudentMetricsService       $studentMetrics,
    StudentStatisticsService    $studentStatistics,
    AttendanceMetricsService    $attendanceMetrics,
    TeacherStatisticsService    $teacherStatistics,
    DepartmentStatisticsService $departmentStatistics,
    FinancialMetricsService     $financialMetrics
  )
  {
    $this->studentMetrics = $studentMetrics;
    $this->studentStatistics = $studentStatistics;
    $this->attendanceMetrics = $attendanceMetrics;
    $this->teacherStatistics = $teacherStatistics;
    $this->departmentStatistics = $departmentStatistics;
    $this->financialMetrics = $financialMetrics;
  }

  public function index(): Factory|Application|View
  {
    $user = auth()->user();
    $schoolId = $user->school_id;

    $this->studentMetrics->setSchoolId($schoolId);

    $studentStatistics = $this->studentStatistics->calculateSimpleStudentsCountsAndPercentages($schoolId);
    $genderLevelRatio = $this->studentStatistics->getGenderLevelRatio($schoolId);
    $attendances = [
      'totalClasses' => $this->attendanceMetrics->getTotalClasses(),
      'totalStreams' => $this->attendanceMetrics->getTotalStreams()
    ];

    $termWiseEnrollment = $this->studentStatistics->getTermWiseEnrollment($schoolId);
    $newContinuingStudents = $this->studentStatistics->getNewVsContinuingStudents($schoolId);

    $totalStudents = $this->studentMetrics->totalStudents();
    $alumniInactiveStudents = $this->studentStatistics->alumniInactiveStudents();
    $attendancePercentage = $this->studentMetrics->attendancePercentage();
    $averageGrades = $this->studentMetrics->averageGrades();

    $teacherStatistics = $this->teacherStatistics->calculateTeacherStatistics($schoolId);
    $departmentDistribution = $this->teacherStatistics->getDepartmentDistribution($schoolId);
    $qualificationDistribution = $this->teacherStatistics->getQualificationDistribution($schoolId);
    $experienceLevels = $this->teacherStatistics->getExperienceLevels($schoolId);
    $specializationCategories = $this->teacherStatistics->getSpecializationCategories($schoolId);

    $departmentStatistics = $this->departmentStatistics->calculateDepartmentStatistics($schoolId);
    $departmentSizeDistribution = $this->departmentStatistics->getDepartmentSizeDistribution($schoolId);
    $departmentActivityMetrics = $this->departmentStatistics->getDepartmentActivityMetrics($schoolId);
    $positionDistribution = $this->departmentStatistics->getPositionDistribution($schoolId);
    $departmentGrowthTrends = $this->departmentStatistics->getDepartmentGrowthTrends($schoolId);

    $feesComparison = $this->financialMetrics->getFeeCollectionComparison($schoolId);


    return view('content.dashboard.dashboards-analytics', compact(
      'user',
      'studentStatistics',
      'alumniInactiveStudents',
      'attendances',
      'genderLevelRatio',
      'totalStudents',
      'attendancePercentage',
      'averageGrades',
      'teacherStatistics',
      'departmentDistribution',
      'qualificationDistribution',
      'experienceLevels',
      'specializationCategories',
      'departmentStatistics',
      'departmentSizeDistribution',
      'departmentActivityMetrics',
      'positionDistribution',
      'departmentGrowthTrends',
      'termWiseEnrollment',
      'newContinuingStudents',
      'feesComparison'
    ));
  }


  public function getFeesComparison(string $period = 'current_term'): JsonResponse
  {
    try {
      $schoolId = auth()->user()->school_id;
      $force = (bool)request()->boolean('force', false);

      $data = $this->financialMetrics->getFeeCollectionComparison($schoolId, $period, $force);

      if (empty($data['classes']) || empty($data['expected']) || empty($data['collected'])) {
        return response()->json([
          'success' => false,
          'message' => 'No data available for the selected period'
        ]);
      }

      return response()->json([
        'success' => true,
        'data' => $data
      ]);
    } catch (Exception $e) {
      Log::error('Fees comparison error: ' . $e->getMessage(), [
        'period' => $period,
        'trace' => $e->getTraceAsString()
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to fetch fees comparison data'
      ], 500);
    }
  }

}
