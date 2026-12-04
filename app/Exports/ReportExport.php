<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReportExport implements FromArray, WithHeadings, WithTitle, WithStrictNullComparison
{
  protected $data;

  public function __construct(array $data)
  {
    $this->data = $data;
  }

  public function array(): array
  {
    // Financial reports (fee type, aged receivables, collection summary)
    if ($sections = self::sections($this->data)) {
      return $this->flattenSections($sections);
    }

    // Handle detailed data if available
    if (!empty($this->data['detailed_data'])) {
      return $this->exportDetailedData();
    }

    // Handle aggregated data
    return $this->exportAggregatedData();
  }

  protected function exportDetailedData(): array
  {
    $rows = [];
    foreach ($this->data['detailed_data'] as $item) {
      $rows[] = $this->formatDetailedRow($item);
    }
    return $rows;
  }

  protected function exportAggregatedData(): array
  {
    $rows = [];
    $data = $this->data['data'] ?? [];

    if (is_array($data) || method_exists($data, 'toArray')) {
      $dataArray = is_array($data) ? $data : $data->toArray();

      foreach ($dataArray as $row) {
        $rows[] = $this->formatAggregatedRow($row);
      }
    }

    // Add summary row if available
    if (!empty($this->data['summary'])) {
      $rows[] = $this->formatSummaryRow();
    }

    return $rows;
  }

  protected function formatDetailedRow(array $item): array
  {
    // Detect report type and format accordingly
    if (isset($item['total_fees'])) {
      // Financial report
      return [
        $item['name'] ?? 'Unknown',
        $item['class'] ?? 'Unknown',
        $item['total_fees'] ?? 0,
        $item['paid'] ?? 0,
        $item['outstanding'] ?? 0,
        $item['last_payment'] ?? 'N/A',
        $item['risk_level'] ?? 'Unknown',
      ];
    } elseif (isset($item['attendance_rate'])) {
      // Attendance report
      return [
        $item['name'] ?? 'Unknown',
        $item['class'] ?? 'Unknown',
        $item['attendance_rate'] ?? 0,
        $item['days_present'] ?? 0,
        $item['days_absent'] ?? 0,
        $item['attendance_level'] ?? 'Unknown',
      ];
    } elseif (isset($item['average_grade'])) {
      // Performance report
      return [
        $item['name'] ?? 'Unknown',
        $item['class'] ?? 'Unknown',
        $item['average_grade'] ?? 0,
        $item['subjects_passed'] ?? 0,
        $item['subjects_failed'] ?? 0,
        $item['performance_level'] ?? 'Unknown',
      ];
    }

    // Fallback for unknown structure
    return array_values($item);
  }

  protected function formatAggregatedRow(array $row): array
  {
    if (isset($row['term'])) {
      // Financial report aggregated data
      return [
        $row['term'] ?? 'Unknown',
        $row['total_collected'] ?? 0,
        $row['total_due'] ?? 0,
        $row['completion_rate'] ?? 0,
        $row['students_count'] ?? 0,
      ];
    } elseif (isset($row['period'])) {
      // Attendance report aggregated data
      return [
        $row['period'] ?? 'Unknown',
        $row['attendance_rate'] ?? 0,
        $row['students_count'] ?? 0,
      ];
    }

    // Fallback for unknown structure
    return array_values($row);
  }

  protected function formatSummaryRow(): array
  {
    $summary = $this->data['summary'];

    if (isset($summary['total_collected'])) {
      // Financial summary
      return [
        'TOTAL',
        $summary['total_collected'] ?? 0,
        $summary['total_due'] ?? 0,
        $summary['completion_rate'] ?? 0,
        $summary['total_students'] ?? 0,
      ];
    } elseif (isset($summary['attendance_rate'])) {
      // Attendance summary
      return [
        'AVERAGE',
        $summary['attendance_rate'] ?? 0,
        $summary['total_students'] ?? 0,
      ];
    }

    return ['SUMMARY', ...array_values($summary)];
  }

  public function headings(): array
  {
    if (self::sections($this->data)) {
      return [$this->data['title'] ?? 'Report'];
    }

    // Handle detailed data headings
    if (!empty($this->data['detailed_data'])) {
      $firstItem = reset($this->data['detailed_data']);

      if (isset($firstItem['total_fees'])) {
        return ['Name', 'Class', 'Total Fees', 'Paid', 'Outstanding', 'Last Payment', 'Risk Level'];
      } elseif (isset($firstItem['attendance_rate'])) {
        return ['Name', 'Class', 'Attendance Rate (%)', 'Days Present', 'Days Absent', 'Attendance Level'];
      } elseif (isset($firstItem['average_grade'])) {
        return ['Name', 'Class', 'Average Grade', 'Subjects Passed', 'Subjects Failed', 'Performance Level'];
      }
    }

    // Handle aggregated data headings
    $data = $this->data['data'] ?? [];
    if (!empty($data)) {
      $firstRow = is_array($data) ? reset($data) : $data->first();

      if (isset($firstRow['term'])) {
        return ['Term', 'Total Collected', 'Total Due', 'Completion Rate (%)', 'Students Count'];
      } elseif (isset($firstRow['period'])) {
        return ['Period', 'Attendance Rate (%)', 'Students Count'];
      }
    }

    // Fallback headings
    return ['Data', 'Value'];
  }

  public function title(): string
  {
    // Excel sheet names: max 31 chars, none of : \ / ? * [ ]
    $title = preg_replace('/[:\\\\\/?*\[\]]/', '-', $this->data['title'] ?? 'Report');

    return mb_substr(trim($title), 0, 31) ?: 'Report';
  }

  /**
   * One sheet: generated line, then each section as a heading row,
   * a column-header row and its data rows, separated by a blank row.
   */
  protected function flattenSections(array $sections): array
  {
    $rows = [['Generated: ' . ($this->data['generated_at'] ?? now()->format('F j, Y H:i'))]];

    foreach ($sections as $section) {
      $rows[] = [];
      $rows[] = [strtoupper($section['title'])];
      $rows[] = $section['headings'];
      foreach ($section['rows'] as $row) {
        $rows[] = $row;
      }
    }

    return $rows;
  }

  /**
   * Table sections for the financial reports, shared by the Excel export
   * and the PDF view. Returns [] for any other report shape.
   *
   * @return array<int, array{title: string, headings: array, rows: array}>
   */
  public static function sections(array $data): array
  {
    // Reports that build their own sections
    if (!empty($data['sections'])) {
      return $data['sections'];
    }

    // Fee type breakdown
    if (array_key_exists('type_breakdown', $data)) {
      $s = $data['summary'] ?? [];
      $sections = [[
        'title' => 'Summary',
        'headings' => ['Measure', 'Value'],
        'rows' => [
          ['Total of all fee items (UGX)', (float) ($s['total_amount'] ?? 0)],
          ['Fee items', (int) ($s['total_components'] ?? 0)],
          ['Fee structures with a breakdown', (int) ($s['total_structures'] ?? 0)],
          ['Fee types used', (int) ($s['unique_types'] ?? 0)],
          ['Mandatory items', (int) ($s['mandatory_components'] ?? 0)],
          ['Optional items', (int) ($s['optional_components'] ?? 0)],
        ],
      ]];

      // Structures with no breakdown are not in the totals above; list them so nobody reads the total as full fees
      $cov = $data['coverage'] ?? null;
      if ($cov) {
        $sections[0]['rows'][] = ['Fee structures in this selection', (int) $cov['structures']];
        $sections[0]['rows'][] = ['Structures with no breakdown (not counted)', (int) $cov['unitemised_count']];
        $sections[0]['rows'][] = ['Fees in structures with no breakdown (UGX)', (float) $cov['unitemised_amount']];

        if (!empty($cov['unitemised'])) {
          $sections[] = [
            'title' => 'Fee structures with no breakdown (not counted above)',
            'headings' => ['Term', 'Class', 'Scholar type', 'Structure amount (UGX)'],
            'rows' => array_map(fn ($u) => [$u['term_name'] ?? '', $u['class_name'], $u['scholar_type'], (float) $u['amount']], $cov['unitemised']),
          ];
        }
      }

      $sections[] = [
        'title' => 'By fee type',
        'headings' => ['Fee type', 'Items', 'Structures', 'Total (UGX)', 'Share (%)'],
        'rows' => array_map(fn ($t) => [
          $t['label'] ?? $t['type'] ?? '',
          (int) ($t['count'] ?? 0),
          (int) ($t['structures_count'] ?? 0),
          (float) ($t['total_amount'] ?? 0),
          (float) ($t['percentage'] ?? 0),
        ], $data['type_breakdown'] ?? []),
      ];

      $sections[] = [
        'title' => 'By class',
        'headings' => ['Class', 'Items', 'Total (UGX)', 'Average per item (UGX)', 'Share (%)'],
        'rows' => array_map(fn ($c) => [
          $c['class_name'] ?? '',
          (int) ($c['components_count'] ?? 0),
          (float) ($c['total_amount'] ?? 0),
          ($c['components_count'] ?? 0) > 0 ? round($c['total_amount'] / $c['components_count']) : 0,
          (float) ($c['percentage'] ?? 0),
        ], $data['class_breakdown'] ?? []),
      ];

      if (!empty($data['term_breakdown'])) {
        $sections[] = [
          'title' => 'By term',
          'headings' => ['Term', 'Items', 'Total (UGX)', 'Share (%)'],
          'rows' => array_map(fn ($t) => [
            $t['term_name'] ?? '',
            (int) ($t['components_count'] ?? 0),
            (float) ($t['total_amount'] ?? 0),
            (float) ($t['percentage'] ?? 0),
          ], $data['term_breakdown']),
        ];
      }

      $sections[] = [
        'title' => 'Fee items',
        'headings' => ['Item', 'Fee type', 'Class', 'Scholar type', 'Year', 'Mandatory', 'Amount (UGX)'],
        'rows' => array_map(fn ($c) => [
          $c['name'] ?? '',
          $c['type_label'] ?? $c['type'] ?? '',
          $c['class_name'] ?? '',
          ucfirst((string) ($c['scholar_type'] ?? '')),
          $c['year'] ?? '',
          !empty($c['is_mandatory']) ? 'Yes' : 'No',
          (float) ($c['amount'] ?? 0),
        ], $data['detailed_components'] ?? []),
      ];

      return $sections;
    }

    // Aged receivables
    if (array_key_exists('student_details', $data)) {
      $s = $data['summary'] ?? [];
      return [
        [
          'title' => 'Summary',
          'headings' => ['Measure', 'Value'],
          'rows' => [
            ['As of', $data['as_of_date'] ?? ''],
            ['Total outstanding (UGX)', (float) ($s['total_outstanding'] ?? 0)],
            ['Students with a balance', (int) ($s['students_with_balance'] ?? 0)],
            ['Average outstanding (UGX)', (float) ($s['average_outstanding'] ?? 0)],
            ['High risk students', (int) ($s['high_risk_count'] ?? 0)],
            ['Medium risk students', (int) ($s['medium_risk_count'] ?? 0)],
            ['Low risk students', (int) ($s['low_risk_count'] ?? 0)],
            ['Oldest debt (days)', (int) ($s['oldest_debt_days'] ?? 0)],
          ],
        ],
        [
          'title' => 'By age',
          'headings' => ['Age bucket', 'Students', 'Outstanding (UGX)', 'Share (%)'],
          'rows' => array_map(fn ($b) => [
            $b['label'] ?? $b['bucket'] ?? '',
            (int) ($b['count'] ?? 0),
            (float) ($b['total_amount'] ?? 0),
            (float) ($b['percentage'] ?? 0),
          ], $data['bucket_summary'] ?? []),
        ],
        [
          'title' => 'By class',
          'headings' => ['Class', 'Students', 'Outstanding (UGX)'],
          'rows' => array_map(fn ($c) => [
            $c['class_name'] ?? '',
            (int) ($c['students_count'] ?? 0),
            (float) ($c['total_outstanding'] ?? 0),
          ], $data['class_breakdown'] ?? []),
        ],
        [
          'title' => 'Students',
          'headings' => ['Code', 'Student', 'Class', 'Term', 'Outstanding (UGX)', 'Days outstanding', 'Age bucket', 'Risk', 'Phone', 'Last transaction'],
          'rows' => array_map(fn ($r) => [
            $r['student_code'] ?? '',
            $r['student_name'] ?? '',
            $r['class_name'] ?? '',
            trim(($r['term'] ?? '') . ' ' . ($r['academic_year'] ?? '')),
            (float) ($r['outstanding'] ?? 0),
            (int) ($r['days_outstanding'] ?? 0),
            $r['bucket_label'] ?? '',
            ucfirst((string) ($r['risk_level'] ?? '')),
            $r['contact_phone'] ?? '',
            $r['last_transaction'] ?? '',
          ], $data['student_details'] ?? []),
        ],
      ];
    }

    // Collection summary (and any report that only carries label => value pairs)
    if (!empty($data['summary']) && empty($data['data']) && empty($data['detailed_data'])
      && collect($data['summary'])->every(fn ($v) => is_scalar($v) || $v === null)) {
      return [[
        'title' => 'Summary',
        'headings' => ['Measure', 'Value'],
        'rows' => collect($data['summary'])->map(fn ($v, $k) => [
          is_string($k) ? ucfirst(str_replace('_', ' ', $k)) : $k,
          $v,
        ])->values()->all(),
      ]];
    }

    return [];
  }
}
