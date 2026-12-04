<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Services\dashboard\AttendanceMetricsService;
use App\Services\students\StudentStatisticsService;
use Illuminate\Http\JsonResponse;
use Log;

class StudentStatisticsController extends Controller
{
  protected StudentStatisticsService $statisticsService;
  protected AttendanceMetricsService $attendanceMetrics;

  public function __construct(
    StudentStatisticsService $statisticsService,
    AttendanceMetricsService $attendanceMetricsService
  )
  {
    $this->statisticsService = $statisticsService;
    $this->attendanceMetrics = $attendanceMetricsService;
  }

  public function genderLevelRatio(): JsonResponse
  {
    $schoolId = optional(auth()->user())->school_id;
    if (!$schoolId) {
      Log::debug('No school ID found for user');
      return response()->json(['error' => 'Unauthorized'], 401);
    }

    $genderLevelData = $this->statisticsService->getGenderLevelRatio($schoolId);
    Log::debug('Gender Level Data:', ['data' => $genderLevelData]);

    if (empty($genderLevelData)) {
      return response()->json(['error' => 'Data not available'], 404);
    }

    return response()->json($genderLevelData);
  }


  public function studentsSimpleCountsAndPercentages(): JsonResponse
  {
    $user = auth()->user();
    $schoolId = $user->school_id;

    $statistics = $this->statisticsService->calculateSimpleStudentsCountsAndPercentages($schoolId);

    return response()->json($statistics);
  }

}
