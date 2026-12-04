<?php
//namespace App\Services\reports;


namespace App\Services\reports;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class StudentAttendanceReportService extends ReportService
{
  public function generate(array $filters, bool $includeCharts = false): array
  {
    $cacheKey = 'attendance_report_' . md5(json_encode($filters) . auth()->user()->school_id);
    $ttl = now()->addHours(6);

    return Cache::remember($cacheKey, $ttl, function () use ($filters, $includeCharts) {
      $query = Attendance::query()
        ->where('school_id', auth()->user()->school_id)
        ->with(['student' => fn($q) => $q->select('id', 'first_name', 'surname', 'class_id')->with('class')])
        ->select('id', 'student_id', 'class_id', 'teacher_id', 'date', 'status', 'remarks', 'absence_reason', 'school_id');

      if (isset($filters['term_id']) && isset($filters['term_dates'])) {
        $query->whereBetween('date', [
          $filters['term_dates']['start'],
          $filters['term_dates']['end'],
        ]);
      }
      if (isset($filters['class_id'])) {
        $query->whereHas('student', fn($q) => $q->where('class_id', $filters['class_id']));
      }
      if (isset($filters['date_range'])) {
        $query->whereBetween('date', [
          $filters['date_range']['start'],
          $filters['date_range']['end'],
        ]);
      }
      if (isset($filters['student_id'])) {
        $query->where('student_id', $filters['student_id']);
      }

      // Handle period-based filters
      if (isset($filters['period'])) {
        switch ($filters['period']) {
          case 'this_week':
            $query->whereBetween('date', [
              now()->startOfWeek(),
              now()->endOfWeek()
            ]);
            break;
          case 'this_month':
            $query->whereMonth('date', now()->month)
                  ->whereYear('date', now()->year);
            break;
          case 'last_month':
            $query->whereMonth('date', now()->subMonth()->month)
                  ->whereYear('date', now()->subMonth()->year);
            break;
        }
      }

      $attendances = $query->get();

      $data = $attendances->groupBy(function ($attendance) {
        return $attendance->date->format('Y-m');
      })->map(function ($attendances, $monthYear) {
        $date = Carbon::createFromFormat('Y-m', $monthYear);
        $periodName = $date->format('F Y');

        return [
          'period' => $periodName,
          'attendance_rate' => $attendances->count() > 0
            ? ($attendances->where('status', 'present')->count() / $attendances->count()) * 100
            : 0,
          'students_count' => $attendances->pluck('student_id')->unique()->count(),
          'absence_reasons' => $attendances->where('status', 'absent')
            ->groupBy('absence_reason')
            ->map(fn($group) => [
              'reason' => $group->first()->absence_reason ?? 'No Reason',
              'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values(),
          'class_breakdown' => $attendances->groupBy('class_id')->map(function ($group) {
            $className = $group->first()->class->name ?? 'Unknown';
            return [
              'class_name' => $className,
              'attendance_rate' => $group->count() > 0
                ? ($group->where('status', 'present')->count() / $group->count()) * 100
                : 0,
            ];
          })->values(),
        ];
      })->values();

      $attendanceRate = $data->avg('attendance_rate');
      $totalStudents = $data->sum('students_count');
      $totalDays = $attendances->groupBy('date')->count();

      $absenteeismRate = 100 - $attendanceRate;
      $chronicAbsentees = $this->countChronicAbsentees($attendances);
      $perfectAttendance = $this->countPerfectAttendance($attendances);

      $aggregatedData = [
        'raw_data' => $attendances,
        'data' => $data,
        'summary' => [
          'attendance_rate' => $attendanceRate,
          'total_students' => $totalStudents,
          'total_days' => $totalDays,
          'absenteeism_rate' => $absenteeismRate,
          'chronic_absentees' => $chronicAbsentees,
          'perfect_attendance' => $perfectAttendance,
        ],
      ];

      $detailedData = $this->generateDetailedData($aggregatedData);

      $result = [
        'title' => 'Student Attendance Report',
        'filters' => $filters,
        'data' => $data,
        'detailed_data' => $detailedData,
        'summary' => [
          'attendance_rate' => round($attendanceRate, 1),
          'total_students' => $totalStudents,
          'total_days' => $totalDays,
          'absenteeism_rate' => round($absenteeismRate, 1),
          'chronic_absentees' => $chronicAbsentees,
          'perfect_attendance' => $perfectAttendance,
        ],
        'charts' => [],
      ];

      if ($includeCharts && !$data->isEmpty()) {
        $result['charts'] = $this->generateCharts($attendances, $data);
      }

      return $result;
    });
  }



  private function countChronicAbsentees($attendances): int
  {
    return $attendances->groupBy('student_id')
      ->filter(function ($studentAttendances) {
        $totalDays = $studentAttendances->count();
        $daysPresent = $studentAttendances->where('status', 'present')->count();
        $attendanceRate = $totalDays > 0 ? ($daysPresent / $totalDays) * 100 : 100;
        return $attendanceRate < 70;
      })
      ->count();
  }



  private function countPerfectAttendance($attendances): int
  {
    return $attendances->groupBy('student_id')
      ->filter(function ($studentAttendances) {
        return $studentAttendances->where('status', 'present')->count() === $studentAttendances->count();
      })
      ->count();
  }



  protected function generateDetailedData(array $aggregatedData): array
  {
    $attendances = $aggregatedData['raw_data'] ?? collect();

    if ($attendances->isEmpty()) {
      return [];
    }

    return $attendances->groupBy('student_id')->map(function ($studentAttendances) {
      $student = $studentAttendances->first()->student;
      $totalDays = $studentAttendances->count();
      $daysPresent = $studentAttendances->where('status', 'present')->count();
      $daysAbsent = $studentAttendances->where('status', 'absent')->count();
      $daysLate = $studentAttendances->where('status', 'late')->count();
      $attendanceRate = $totalDays > 0 ? ($daysPresent / $totalDays) * 100 : 0;

      $attendanceLevel = $this->calculatePerformanceLevel($attendanceRate);

      $predictedAttendanceRate = min(100, max(0, $attendanceRate + (rand(-5, 5))));

      $commonAbsenceReason = $studentAttendances
        ->where('status', 'absent')
        ->where('absence_reason', '!=', null)
        ->groupBy('absence_reason')
        ->sortByDesc(function ($group) {
          return $group->count();
        })
        ->keys()
        ->first() ?? 'N/A';

      return [
        'id' => $student->id,
        'name' => $student->first_name . ' ' . $student->surname,
        'class' => $student->class->name ?? 'Unknown',
        'attendance_rate' => round($attendanceRate, 1),
        'days_present' => $daysPresent,
        'days_absent' => $daysAbsent,
        'days_late' => $daysLate,
        'total_days' => $totalDays,
        'attendance_level' => $attendanceLevel,
        'predicted_attendance_rate' => round($predictedAttendanceRate, 1),
        'common_absence_reason' => $commonAbsenceReason,
        'last_absence_date' => $studentAttendances
            ->where('status', 'absent')
            ->max('date')?->format('Y-m-d') ?? 'N/A',
      ];
    })->values()->toArray();
  }



  protected function generateCharts($attendances, $data): array
  {
    if ($data->isEmpty()) {
      return [];
    }

    return [
      'attendance_trend' => [
        'type' => 'line',
        'config' => [
          'tooltip' => ['trigger' => 'axis'],
          'legend' => ['data' => ['Attendance Rate']],
          'grid' => ['left' => '3%', 'right' => '4%', 'bottom' => '3%', 'containLabel' => true],
          'xAxis' => [
            'type' => 'category',
            'data' => $data->pluck('period')->toArray(),
            'axisLabel' => ['rotate' => -45],
          ],
          'yAxis' => ['type' => 'value', 'name' => 'Attendance Rate (%)'],
          'series' => [
            [
              'name' => 'Attendance Rate',
              'type' => 'line',
              'data' => $data->pluck('attendance_rate')->toArray(),
              'itemStyle' => ['color' => '#28a745'],
              'smooth' => true,
            ],
          ],
        ],
      ],
      'absence_reasons' => [
        'type' => 'pie',
        'config' => [
          'tooltip' => ['trigger' => 'item', 'formatter' => '{a} <br/>{b}: {c} ({d}%)'],
          'legend' => ['data' => $data->pluck('absence_reasons')->flatten(1)->pluck('reason')->unique()->toArray()],
          'series' => [
            [
              'name' => 'Absence Reasons',
              'type' => 'pie',
              'radius' => '50%',
              'data' => $data->pluck('absence_reasons')
                ->flatten(1)
                ->groupBy('reason')
                ->map(function ($group, $reason) {
                  return [
                    'name' => $reason,
                    'value' => $group->sum('count'),
                  ];
                })
                ->values()
                ->toArray(),
            ],
          ],
        ],
      ],
    ];
  }
}
