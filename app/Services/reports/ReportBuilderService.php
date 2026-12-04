<?php
//namespace App\Services\reports;


namespace App\Services\reports;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\ReportTemplate;
use App\Models\StudentStatement;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportBuilderService
{
  public function createTemplate(array $data): ReportTemplate
  {
    return ReportTemplate::create([
      'school_id' => auth()->user()->school_id,
      'user_id' => auth()->id(),
      'name' => $data['name'],
      'type' => $data['type'],
      'group_by' => $data['group_by'],
      'metrics' => $data['metrics'],
      'filters' => array_filter([
        'term_id' => $data['term_id'] ?? null,
        'class_id' => $data['class_id'] ?? null,
        'subject_id' => $data['subject_id'] ?? null,
        'date_range' => array_filter([
          'start' => $data['date_range']['start'] ?? null,
          'end' => $data['date_range']['end'] ?? null,
        ]),
      ]),
    ]);
  }

  public function generateFromTemplate(ReportTemplate $template, array $additionalFilters = [], bool $includeCharts = false): array
  {
    $cacheKey = 'custom_report_' . $template->id . '_' . md5(json_encode($additionalFilters));
    $ttl = now()->addHours(6);

    return Cache::remember($cacheKey, $ttl, function () use ($template, $additionalFilters, $includeCharts) {
      $filters = array_merge($template->filters, array_filter($additionalFilters));
      $query = $this->buildQuery($template->type, $template->group_by, $template->metrics, $filters);

      $rawData = $query->get();

      $data = $rawData->map(function ($row) use ($template) {
        $result = ['group' => $row->group_name];
        foreach ($template->metrics as $metric) {
          $result[$metric['name']] = $row->{$metric['name']};
        }
        return $result;
      })->values();

      $summary = $this->calculateSummary($data, $template->metrics, $template);

      $aggregatedData = [
        'raw_data' => $rawData,
        'data' => $data,
        'summary' => $summary,
        'template' => $template,
      ];

      $detailedData = $this->generateDetailedData($aggregatedData);

      $result = [
        'title' => $template->name,
        'filters' => $filters,
        'data' => $data,
        'detailed_data' => $detailedData,
        'summary' => $summary,
        'charts' => [],
      ];

      if ($includeCharts && !$data->isEmpty()) {
        $result['charts'] = $this->generateCharts($data, $template->metrics);
      }

      return $result;
    });
  }


  protected function buildQuery(string $type, string $groupBy, array $metrics, array $filters)
  {
    $model = $this->getModelForType($type);

    $query = $model::query()->where('school_id', auth()->user()->school_id);

    $query = $this->applyFilters($query, $filters, $type);

    $query = $this->setupGroupingAndSelections($query, $type, $groupBy, $metrics);

    return $query;
  }


  private function getModelForType(string $type): string
  {
    return match ($type) {
      'fees' => StudentStatement::class,
      'attendance' => Attendance::class,
      'performance' => Grade::class,
      default => throw new Exception('Invalid report type.'),
    };
  }


  private function applyFilters($query, array $filters, string $type)
  {
    if (isset($filters['term_id']) && isset($filters['term_dates']) && $type === 'attendance') {
      $query->whereBetween('date', [
        $filters['term_dates']['start'],
        $filters['term_dates']['end'],
      ]);
    } elseif (isset($filters['term_id']) && $type !== 'attendance') {
      $query->where('term_id', $filters['term_id']);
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

    if (isset($filters['subject_id']) && $type === 'performance') {
      $query->where('subject_id', $filters['subject_id']);
    }

    return $query;
  }


  private function setupGroupingAndSelections($query, string $type, string $groupBy, array $metrics)
  {
    $groupByColumn = $this->getGroupByColumn($type, $groupBy);

    $selects = ["{$groupByColumn} as group_id"];

    $selects[] = $this->getGroupNameSelection($type, $groupBy);

    foreach ($metrics as $metric) {
      $selects[] = $this->getMetricSelection($metric);
    }

    $joins = $this->getRequiredJoins($type, $groupBy);

    $query->select($selects);

    foreach ($joins as $join) {
      $query->join(...$join);
    }

    return $query->groupBy('group_id', 'group_name');
  }


  private function getGroupByColumn(string $type, string $groupBy): string
  {
    if ($type === 'attendance' && $groupBy === 'term_id') {
      return DB::raw('DATE_FORMAT(date, "%Y-%m")');
    }

    if ($type === 'attendance' && $groupBy === 'class_id') {
      return 'class_id';
    }

    return match ($groupBy) {
      'term_id' => 'term_id',
      'class_id' => 'student.class_id',
      'student_id' => 'student_id',
      default => throw new Exception('Invalid group by field.'),
    };
  }


  private function getGroupNameSelection(string $type, string $groupBy)
  {
    if ($type === 'attendance' && $groupBy === 'term_id') {
      return DB::raw('DATE_FORMAT(date, "%M %Y") as group_name');
    }

    if ($type === 'attendance' && $groupBy === 'class_id') {
      return DB::raw('classes.name as group_name');
    }

    return match ($groupBy) {
      'term_id' => DB::raw('CONCAT(terms.type, " (", terms.academic_year, ")") as group_name'),
      'class_id' => DB::raw('classes.name as group_name'),
      'student_id' => DB::raw('CONCAT(students.first_name, " ", students.surname) as group_name'),
      default => throw new Exception('Invalid group by field.'),
    };
  }


  private function getMetricSelection(array $metric): string
  {
    $column = $metric['column'];

    return match ($metric['type']) {
      'sum' => DB::raw("SUM({$column}) as {$metric['name']}"),
      'avg' => DB::raw("AVG({$column}) as {$metric['name']}"),
      'count' => DB::raw("COUNT({$column}) as {$metric['name']}"),
      default => throw new Exception('Invalid metric type.'),
    };
  }


  private function getRequiredJoins(string $type, string $groupBy): array
  {
    $joins = [];

    if ($type === 'attendance' && $groupBy === 'class_id') {
      $joins[] = ['classes', 'classes.id', '=', 'class_id'];
    } elseif ($groupBy === 'term_id' && $type !== 'attendance') {
      $joins[] = ['terms', 'terms.id', '=', 'term_id'];
    } elseif ($groupBy === 'class_id' && $type !== 'attendance') {
      $joins[] = ['classes', 'classes.id', '=', 'student.class_id'];
      $joins[] = ['students', 'students.id', '=', 'student_id'];
    } elseif ($groupBy === 'student_id') {
      $joins[] = ['students', 'students.id', '=', 'student_id'];
    }

    return $joins;
  }


  protected function calculateSummary($data, $metrics, $template = null): array
  {
    $summary = [];
    foreach ($metrics as $metric) {
      $summary[$metric['name']] = match ($metric['type']) {
        'sum' => $data->sum($metric['name']),
        'avg' => $data->avg($metric['name']),
        'count' => $data->sum($metric['name']),
      };
    }

    if ($template && $template->type === 'fees') {
      $summary = $this->enhanceFeeSummary($summary, $data);
    }

    return $summary;
  }


  private function enhanceFeeSummary(array $summary, $data): array
  {
    if (!isset($summary['total_collected'])) {
      $summary['total_collected'] = $summary['total_paid'] ?? $data->sum('total_paid') ?? 0;
    }

    $completionRate = $summary['completion_rate'] ?? 0;
    $totalCollected = $summary['total_collected'] ?? 0;

    return array_merge($summary, [
      'cash_flow_score' => $summary['cash_flow_score'] ?? min(100, round($completionRate + 5)),
      'overall_completion_rate' => $summary['overall_completion_rate'] ?? $completionRate,
      'predicted_revenue' => $summary['predicted_revenue'] ?? round($totalCollected * 1.1),
    ]);
  }


  protected function generateDetailedData(array $aggregatedData): array
  {
    $rawData = $aggregatedData['raw_data'] ?? collect();
    $template = $aggregatedData['template'] ?? null;

    if ($rawData->isEmpty() || !$template) {
      return [];
    }

    return match ($template->type) {
      'fees' => $this->generateFeesDetailedData($rawData),
      'attendance' => $this->generateAttendanceDetailedData($rawData),
      'performance' => $this->generatePerformanceDetailedData($rawData),
      default => [],
    };
  }


  private function generateFeesDetailedData($rawData): array
  {
    if ($rawData->first() && isset($rawData->first()->student_id)) {
      return $rawData->groupBy('student_id')->map(function ($studentData) {
        $student = $studentData->first()->student ?? null;
        if (!$student) return null;

        $totalFees = $studentData->sum('amount_due') + $studentData->sum('amount_paid');
        $paid = $studentData->sum('amount_paid');
        $outstanding = $studentData->sum('amount_due');

        return [
          'id' => $student->id,
          'name' => $student->first_name . ' ' . $student->surname,
          'class' => $student->class->name ?? 'Unknown',
          'total_fees' => $totalFees,
          'paid' => $paid,
          'outstanding' => $outstanding,
          'last_payment' => $studentData->max('payment_date') ? $studentData->max('payment_date')->format('Y-m-d') : 'N/A',
          'risk_level' => $this->calculateRiskLevel($paid, $totalFees),
          'risk_score' => $this->calculateRiskScore($paid, $totalFees),
          'predicted_payment_date' => now()->addDays(30)->format('Y-m-d'),
        ];
      })->filter()->values()->toArray();
    }

    return [];
  }


  private function calculateRiskLevel(float $paid, float $totalFees): string
  {
    if ($totalFees <= 0) return 'low';

    $paymentRatio = $paid / $totalFees;

    if ($paymentRatio >= 0.8) return 'low';
    if ($paymentRatio >= 0.5) return 'medium';
    return 'high';
  }


  private function calculateRiskScore(float $paid, float $totalFees): int
  {
    if ($totalFees <= 0) return 0;

    $paymentRatio = $paid / $totalFees;
    return min(100, round((1 - $paymentRatio) * 100));
  }


  private function generateAttendanceDetailedData($rawData): array
  {
    if ($rawData->first() && isset($rawData->first()->student_id)) {
      return $rawData->groupBy('student_id')->map(function ($studentData) {
        $student = $studentData->first()->student ?? null;
        if (!$student) return null;

        $totalDays = $studentData->count();
        $daysPresent = $studentData->where('status', 'present')->count();
        $daysAbsent = $totalDays - $daysPresent;
        $attendanceRate = $totalDays > 0 ? ($daysPresent / $totalDays) * 100 : 0;

        return [
          'id' => $student->id,
          'name' => $student->first_name . ' ' . $student->surname,
          'class' => $student->class->name ?? 'Unknown',
          'attendance_rate' => round($attendanceRate, 1),
          'days_present' => $daysPresent,
          'days_absent' => $daysAbsent,
          'attendance_level' => $this->calculateAttendanceLevel($attendanceRate),
          'predicted_attendance_rate' => round(min(100, $attendanceRate + (rand(-5, 5))), 1),
        ];
      })->filter()->values()->toArray();
    }

    return [];
  }


  private function calculateAttendanceLevel(float $attendanceRate): string
  {
    if ($attendanceRate >= 90) return 'high';
    if ($attendanceRate >= 70) return 'medium';
    return 'low';
  }


  private function generatePerformanceDetailedData($rawData): array
  {
    if ($rawData->first() && isset($rawData->first()->student_id)) {
      return $rawData->groupBy('student_id')->map(function ($studentData) {
        $student = $studentData->first()->student ?? null;
        if (!$student) return null;

        $averageGrade = $studentData->avg('score');
        $subjectsPassed = $studentData->where('score', '>=', 50)->count();
        $subjectsFailed = $studentData->where('score', '<', 50)->count();

        return [
          'id' => $student->id,
          'name' => $student->first_name . ' ' . $student->surname,
          'class' => $student->class->name ?? 'Unknown',
          'average_grade' => round($averageGrade, 1),
          'subjects_passed' => $subjectsPassed,
          'subjects_failed' => $subjectsFailed,
          'performance_level' => $this->calculatePerformanceLevel($averageGrade),
          'predicted_grade' => round(min(100, $averageGrade + (rand(-5, 5))), 1),
        ];
      })->filter()->values()->toArray();
    }

    return [];
  }


  private function calculatePerformanceLevel(float $averageGrade): string
  {
    if ($averageGrade >= 80) return 'high';
    if ($averageGrade >= 50) return 'medium';
    return 'low';
  }

  protected function generateCharts($data, $metrics): array
  {
    $groups = $data->pluck('group')->toArray();
    $charts = [];

    foreach ($metrics as $metric) {
      $charts[$metric['name']] = [
        'type' => 'bar',
        'config' => [
          'tooltip' => ['trigger' => 'axis'],
          'legend' => ['data' => [$metric['name']]],
          'grid' => ['left' => '3%', 'right' => '4%', 'bottom' => '3%', 'containLabel' => true],
          'toolbox' => ['feature' => ['saveAsImage' => [], 'dataZoom' => [], 'restore' => []]],
          'xAxis' => [
            'type' => 'category',
            'data' => $groups,
            'axisLabel' => ['rotate' => -45],
          ],
          'yAxis' => ['type' => 'value', 'name' => $metric['name']],
          'series' => [
            [
              'name' => $metric['name'],
              'type' => 'bar',
              'data' => $data->pluck($metric['name'])->toArray(),
              'itemStyle' => ['color' => '#36a2eb'],
            ],
          ],
        ],
      ];
    }

    return $charts;
  }
}
