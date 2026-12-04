<?php

namespace App\Services\dashboard;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttendanceMetricsService
{

  protected ?int $schoolId = null;

  public function getTotalClasses(): int
  {
    $this->ensureSchoolId();

    return Cache::remember(
      "school:{$this->schoolId}:total_unique_classes",
      now()->addHours(1),
      fn() => DB::table('classes')
        ->where('school_id', $this->schoolId)
        ->where('active', 1)
        ->whereNull('deleted_at')
        ->distinct()
        ->select('name', 'order', 'level')
        ->count()
    );
  }

  protected function ensureSchoolId(): void
  {
    if (!$this->schoolId) {
      $user = Auth::user();

      if (!$user || !$user->school_id) {
        throw new InvalidArgumentException('No valid school ID found. User might not be authenticated or missing school assignment.');
      }

      $this->schoolId = $user->school_id;
    }
  }

  public function getTotalStreams(): mixed
  {
    $this->ensureSchoolId();

    return Cache::remember(
      "school:{$this->schoolId}:total_unique_streams",
      now()->addHours(1),
      fn() => DB::table('classes')
        ->where('school_id', $this->schoolId)
        ->where('active', 1)
        ->whereNull('deleted_at')
        ->select('level')
        ->distinct()
        ->count()
    );
  }

  public function getOverallAttendanceRate(int $schoolId): float
  {
  }

  public function getClasswiseAttendance(int $schoolId): array
  {
  }

  public function getTeacherAttendanceMetrics(int $schoolId): array
  {
  }

  public function getAttendanceTrends(int $schoolId): array
  {
  }
}
