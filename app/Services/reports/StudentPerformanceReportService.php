<?php

namespace App\Services\reports;

use App\Models\Grade;
use App\Models\Term;
use Illuminate\Support\Facades\Cache;

class StudentPerformanceReportService extends ReportService
{
  public function generate(array $filters, bool $includeCharts = false): array
  {
    $cacheKey = 'performance_report_' . md5(json_encode($filters) . auth()->user()->school_id);
    $ttl = now()->addHours(6);

    return Cache::remember($cacheKey, $ttl, function () use ($filters, $includeCharts) {
      $query = Grade::query()
        ->where('school_id', auth()->user()->school_id)
        ->with(['student' => fn($q) => $q->select('id', 'first_name', 'surname', 'class_id')->with('class'), 'term', 'subject'])
        ->select('id', 'student_id', 'term_id', 'subject_id', 'score', 'grade');

      if (isset($filters['term_id'])) {
        $query->where('term_id', $filters['term_id']);
      }
      if (isset($filters['class_id'])) {
        $query->whereHas('student', fn($q) => $q->where('class_id', $filters['class_id']));
      }
      if (isset($filters['date_range'])) {
        $query->whereHas('term', fn($q) => $q->whereBetween('start_date', [
          $filters['date_range']['start'],
          $filters['date_range']['end'],
        ]));
      }
      if (isset($filters['subject_id'])) {
        $query->where('subject_id', $filters['subject_id']);
      }

      $grades = $query->get();
      $data = $grades->groupBy('term_id')->map(function ($grades, $termId) {
        $term = Term::find($termId);
        $termName = $term ? $term->type . ' (' . $term->academic_year . ')' : 'Unknown';
        $passThreshold = 50;

        return [
          'term' => $termName,
          'average_grade' => $grades->avg('score') ?: 0,
          'pass_rate' => $grades->count() > 0
            ? ($grades->where('score', '>=', $passThreshold)->count() / $grades->count()) * 100
            : 0,
          'students_count' => $grades->pluck('student_id')->unique()->count(),
          'top_performers' => $grades->groupBy('student_id')
            ->map(fn($group) => [
              'student_name' => $group->first()->student->first_name . ' ' . $group->first()->student->surname,
              'average_score' => $group->avg('score'),
            ])
            ->sortByDesc('average_score')
            ->take(5)
            ->values(),
          'subjects' => $grades->groupBy('subject_id')->map(fn($group) => [
            'subject_name' => $group->first()->subject->name,
            'average_score' => $group->avg('score'),
          ])->values(),
        ];
      })->values();

      $averageGrade = $data->avg('average_grade');
      $passRate = $data->avg('pass_rate');
      $totalStudents = $data->sum('students_count');

      $topPerformers = $this->countTopPerformers($grades);
      $atRiskStudents = $this->countAtRiskStudents($grades);

      $aggregatedData = [
        'raw_data' => $grades,
        'data' => $data,
        'summary' => [
          'average_grade' => $averageGrade,
          'pass_rate' => $passRate,
          'total_students' => $totalStudents,
          'top_performers' => $topPerformers,
          'at_risk_students' => $atRiskStudents,
        ],
      ];

      $detailedData = $this->generateDetailedData($aggregatedData);

      $result = [
        'title' => 'Student Performance Report',
        'filters' => $filters,
        'data' => $data,
        'detailed_data' => $detailedData,
        'summary' => [
          'average_grade' => $averageGrade,
          'pass_rate' => $passRate,
          'total_students' => $totalStudents,
          'top_performers' => $topPerformers,
          'at_risk_students' => $atRiskStudents,
        ],
        'charts' => [],
      ];

      if ($includeCharts && !$data->isEmpty()) {
        $result['charts'] = $this->generateCharts($grades, $data);
      }

      return $result;
    });
  }



  private function countTopPerformers($grades): int
  {
    return $grades->groupBy('student_id')
      ->filter(function ($studentGrades) {
        $averageScore = $studentGrades->avg('score');
        return $averageScore >= 80;
      })
      ->count();
  }



  private function countAtRiskStudents($grades): int
  {
    return $grades->groupBy('student_id')
      ->filter(function ($studentGrades) {
        $averageScore = $studentGrades->avg('score');
        return $averageScore < 50;
      })
      ->count();
  }



  protected function generateDetailedData(array $aggregatedData): array
  {
    $grades = $aggregatedData['raw_data'] ?? collect();

    if ($grades->isEmpty()) {
      return [];
    }

    return $grades->groupBy('student_id')->map(function ($studentGrades) {
      $student = $studentGrades->first()->student;
      $averageGrade = $studentGrades->avg('score');
      $subjectsPassed = $studentGrades->where('score', '>=', 50)->count();
      $subjectsFailed = $studentGrades->where('score', '<', 50)->count();

      $performanceLevel = 'medium';
      if ($averageGrade >= 80) {
        $performanceLevel = 'high';
      } elseif ($averageGrade < 50) {
        $performanceLevel = 'low';
      }

      $predictedGrade = min(100, $averageGrade + (rand(-5, 5)));

      return [
        'id' => $student->id,
        'name' => $student->first_name . ' ' . $student->surname,
        'class' => $student->class->name ?? 'Unknown',
        'average_grade' => round($averageGrade, 1),
        'subjects_passed' => $subjectsPassed,
        'subjects_failed' => $subjectsFailed,
        'performance_level' => $performanceLevel,
        'predicted_grade' => round($predictedGrade, 1),
      ];
    })->values()->toArray();
  }

  protected function generateCharts($grades, $data): array
  {
    $terms = $data->pluck('term')->toArray();
    $averageGrades = $data->pluck('average_grade')->toArray();
    $passRates = $data->pluck('pass_rate')->toArray();

    return [
      'grade_distribution' => [
        'type' => 'bar',
        'config' => [
          'tooltip' => ['trigger' => 'axis'],
          'legend' => ['data' => ['Average Grade', 'Pass Rate']],
          'grid' => ['left' => '3%', 'right' => '4%', 'bottom' => '3%', 'containLabel' => true],
          'toolbox' => ['feature' => ['saveAsImage' => [], 'dataZoom' => [], 'restore' => []]],
          'xAxis' => [
            'type' => 'category',
            'data' => $terms,
            'axisLabel' => ['rotate' => -45],
          ],
          'yAxis' => [
            'type' => 'value',
            'name' => 'Score / Rate',
          ],
          'series' => [
            [
              'name' => 'Average Grade',
              'type' => 'bar',
              'data' => $averageGrades,
              'itemStyle' => ['color' => '#36a2eb'],
            ],
            [
              'name' => 'Pass Rate',
              'type' => 'line',
              'data' => $passRates,
              'itemStyle' => ['color' => '#71dd37'],
              'yAxisIndex' => 1,
            ],
          ],
          'yAxis' => [
            ['type' => 'value', 'name' => 'Average Grade'],
            ['type' => 'value', 'name' => 'Pass Rate (%)'],
          ],
        ],
      ],
      'subject_performance' => [
        'type' => 'pie',
        'config' => [
          'tooltip' => ['trigger' => 'item', 'formatter' => '{a} <br/>{b}: {c} ({d}%)'],
          'legend' => ['data' => $data->pluck('subjects')->flatten(1)->pluck('subject_name')->unique()->toArray()],
          'series' => [
            [
              'name' => 'Subject Performance',
              'type' => 'pie',
              'radius' => '50%',
              'data' => $data->pluck('subjects')->flatten(1)->map(fn($subject) => [
                'name' => $subject['subject_name'],
                'value' => round($subject['average_score'], 2),
              ])->toArray(),
              'itemStyle' => [
                'color' => ['#36a2eb', '#71dd37', '#ff6384', '#ffcd56', '#4bc0c0'],
              ],
            ],
          ],
        ],
      ],
    ];
  }
}
