<?php

namespace App\Services\reports;

use App\Models\Classes;
use App\Models\FeeComponent;
use App\Models\Term;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FeeTypeBreakdownReportService
{
  /** @var array<int, array<int, string>> Class names per school, for this instance only */

  /**
   * Generate the fee type breakdown report
   *
   * @param array $filters
   * @param bool $includeCharts
   * @return array
   */
  public function generate(array $filters, bool $includeCharts = true): array
  {
    try {
      $schoolId = auth()->user()->school_id;
      // The data version is part of the key, so editing a fee structure or component
      // shows up immediately instead of after the cache expires.
      $cacheKey = 'fee_type_breakdown_v3_' . md5(static::class . json_encode($filters) . $schoolId . $this->dataVersion($schoolId) . (int) $includeCharts);
      $ttl = now()->addHours(2);

      return Cache::remember($cacheKey, $ttl, function () use ($filters, $schoolId, $includeCharts) {
        // Get fee components with filters
        $components = $this->getFilteredComponents($filters, $schoolId);

        // Structures with no breakdown are invisible to a component-based report,
        // so say how much of the configured fees the figures actually cover.
        $coverage = $this->coverage($filters, $schoolId);

        if ($components->isEmpty()) {
          return ['coverage' => $coverage] + $this->emptyReportStructure($filters);
        }

        // Generate breakdown by type
        $typeBreakdown = $this->generateTypeBreakdown($components);

        // Generate breakdown by class
        $classBreakdown = $this->generateClassBreakdown($components, $schoolId);

        // Generate breakdown by term
        $termBreakdown = $this->generateTermBreakdown($components, $schoolId);

        // Calculate summary statistics
        $summary = $this->calculateSummary($components, $typeBreakdown);

        // Build result
        $result = [
          'title' => $this->generateReportTitle($filters),
          'generated_at' => Carbon::now()->format('F d, Y H:i'),
          'filters' => $filters,
          'summary' => $summary,
          'type_breakdown' => $typeBreakdown,
          'class_breakdown' => $classBreakdown,
          'term_breakdown' => $termBreakdown,
          'detailed_components' => $this->formatDetailedComponents($components),
          'charts' => [],
          'coverage' => $coverage,
        ];

        if ($includeCharts) {
          $result['charts'] = $this->generateCharts($typeBreakdown, $classBreakdown);
        }

        return $result;
      });
    } catch (Exception $e) {
      Log::error('Fee Type Breakdown Report Error', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      throw $e;
    }
  }

  /**
   * Cheap fingerprint of the school's fee setup, used to invalidate cached reports.
   */
  protected function dataVersion(int $schoolId): string
  {
    $components = FeeComponent::where('school_id', $schoolId)
      ->selectRaw('COUNT(*) as c, MAX(updated_at) as u, SUM(amount) as a')
      ->first();

    $structures = \App\Models\FeesStructure::withoutGlobalScopes()->where('school_id', $schoolId)
      ->selectRaw('COUNT(*) as c, MAX(updated_at) as u, SUM(amount) as a')
      ->first();

    return implode('|', [
      $components->c ?? 0, $components->u ?? '', $components->a ?? 0,
      $structures->c ?? 0, $structures->u ?? '', $structures->a ?? 0,
    ]);
  }

  /**
   * Fee structures in the selection, split into those with and without a component breakdown.
   * The component filter is ignored here: it narrows items, not structures.
   */
  protected function coverage(array $filters, int $schoolId): array
  {
    $query = \App\Models\FeesStructure::query()
      ->withoutGlobalScopes()
      ->where('fees_structures.school_id', $schoolId)
      ->leftJoin('fee_components', 'fee_components.fees_structure_id', '=', 'fees_structures.id')
      ->groupBy('fees_structures.id', 'fees_structures.term_id', 'fees_structures.class_level', 'fees_structures.scholar_type', 'fees_structures.amount')
      ->select([
        'fees_structures.id',
        'fees_structures.term_id',
        'fees_structures.class_level',
        'fees_structures.scholar_type',
        'fees_structures.amount',
      ])
      ->selectRaw('COUNT(fee_components.id) as components');

    foreach (['term_id' => 'term_id', 'academic_year' => 'year', 'class_level' => 'class_level', 'scholar_type' => 'scholar_type'] as $key => $column) {
      if (!empty($filters[$key])) {
        $query->where("fees_structures.{$column}", $filters[$key]);
      }
    }

    $structures = $query->get();
    $terms = Term::where('school_id', $schoolId)
      ->whereIn('id', $structures->pluck('term_id')->filter()->unique())
      ->get(['id', 'type', 'academic_year', 'start_date'])
      ->mapWithKeys(fn ($t) => [$t->id => [trim($t->type . ' ' . ($t->academic_year ?: optional($t->start_date)->format('Y'))), (string) $t->start_date]]);

    $missing = $structures->where('components', 0)
      ->sortBy([
        fn ($a, $b) => strcmp($terms[$b->term_id][1] ?? '', $terms[$a->term_id][1] ?? ''),
        ['class_level', 'asc'],
        ['scholar_type', 'asc'],
      ])
      ->values();

    return [
      'structures' => $structures->count(),
      'itemised' => $structures->where('components', '>', 0)->count(),
      'unitemised_count' => $missing->count(),
      'unitemised_amount' => (float) $missing->sum('amount'),
      'unitemised' => $missing->map(fn ($s) => [
        'term_name' => $terms[$s->term_id][0] ?? 'No term',
        'class_name' => $this->getClassLevelName($s->class_level === null ? null : (int) $s->class_level),
        'scholar_type' => ucfirst((string) $s->scholar_type),
        'amount' => (float) $s->amount,
      ])->all(),
    ];
  }

  /**
   * Get filtered fee components
   */
  protected function getFilteredComponents(array $filters, int $schoolId): Collection
  {
    $query = FeeComponent::query()
      ->where('fee_components.school_id', $schoolId)
      ->join('fees_structures', 'fee_components.fees_structure_id', '=', 'fees_structures.id')
      ->select([
        'fee_components.*',
        'fees_structures.term_id',
        'fees_structures.class_level',
        'fees_structures.scholar_type',
        'fees_structures.scholar_segment',
        'fees_structures.year',
      ]);

    // Apply term filter
    if (!empty($filters['term_id'])) {
      $query->where('fees_structures.term_id', $filters['term_id']);
    }

    // Apply academic year filter
    if (!empty($filters['academic_year'])) {
      $query->where('fees_structures.year', $filters['academic_year']);
    }

    // Apply class level filter
    if (!empty($filters['class_level'])) {
      $query->where('fees_structures.class_level', $filters['class_level']);
    }

    // Apply scholar type filter
    if (!empty($filters['scholar_type'])) {
      $query->where('fees_structures.scholar_type', $filters['scholar_type']);
    }

    // Apply component type filter
    if (!empty($filters['component_type'])) {
      $query->where('fee_components.type', $filters['component_type']);
    }

    return $query->get();
  }

  /**
   * Return empty report structure
   */
  protected function emptyReportStructure(array $filters): array
  {
    return [
      'title' => $this->generateReportTitle($filters),
      'generated_at' => Carbon::now()->format('F d, Y H:i'),
      'filters' => $filters,
      'summary' => [
        'total_amount' => 0,
        'formatted_total' => 'UGX 0',
        'total_components' => 0,
        'total_structures' => 0,
        'unique_types' => 0,
        'average_component_amount' => 0,
        'highest_type' => null,
        'lowest_type' => null,
        'mandatory_components' => 0,
        'optional_components' => 0,
      ],
      'type_breakdown' => [],
      'class_breakdown' => [],
      'term_breakdown' => [],
      'detailed_components' => [],
      'charts' => [],
      'is_empty' => true,
      'message' => 'No fee components found. Please add fee breakdowns to your fee structures to see this report.',
    ];
  }

  /**
   * Generate report title based on filters
   */
  protected function generateReportTitle(array $filters): string
  {
    $parts = ['Fee Type Breakdown Report'];

    if (!empty($filters['term_id'])) {
      $term = Term::find($filters['term_id']);
      if ($term) {
        $parts[] = trim($term->type . ' ' . ($term->academic_year ?: optional($term->start_date)->format('Y')));
      }
    } elseif (!empty($filters['academic_year'])) {
      $parts[] = "Year {$filters['academic_year']}";
    }

    if (!empty($filters['class_level'])) {
      $parts[] = $this->getClassLevelName((int) $filters['class_level']);
    }

    if (!empty($filters['scholar_type'])) {
      $parts[] = ucfirst($filters['scholar_type']);
    }

    return implode(' - ', $parts);
  }

  /**
   * Generate breakdown by component type
   */
  protected function generateTypeBreakdown(Collection $components): array
  {
    $grouped = $components->groupBy('type');
    $total = $components->sum('amount');

    $breakdown = [];
    foreach ($grouped as $type => $items) {
      $typeTotal = $items->sum('amount');
      $breakdown[] = [
        'type' => $type,
        'label' => FeeComponent::TYPES[$type] ?? ucfirst($type),
        'color' => FeeComponent::TYPE_COLORS[$type] ?? '#6b7280',
        'icon' => FeeComponent::TYPE_ICONS[$type] ?? 'bx-dots-horizontal-rounded',
        'total_amount' => $typeTotal,
        'formatted_amount' => 'UGX ' . number_format($typeTotal),
        'percentage' => $total > 0 ? round(($typeTotal / $total) * 100, 1) : 0,
        'count' => $items->count(),
        'structures_count' => $items->unique('fees_structure_id')->count(),
      ];
    }

    // Sort by total amount descending
    usort($breakdown, fn($a, $b) => $b['total_amount'] <=> $a['total_amount']);

    return $breakdown;
  }

  /**
   * Generate breakdown by class level
   */
  protected function generateClassBreakdown(Collection $components, int $schoolId): array
  {
    $grouped = $components->groupBy('class_level');
    $total = $components->sum('amount');

    $breakdown = [];
    foreach ($grouped as $level => $items) {
      $levelTotal = $items->sum('amount');
      $breakdown[] = [
        'class_level' => $level,
        'class_name' => $this->getClassLevelName($level === '' ? null : (int) $level),
        'total_amount' => $levelTotal,
        'formatted_amount' => 'UGX ' . number_format($levelTotal),
        'percentage' => $total > 0 ? round(($levelTotal / $total) * 100, 1) : 0,
        'components_count' => $items->count(),
        'type_distribution' => $items->groupBy('type')->map->sum('amount')->toArray(),
      ];
    }

    // Sort by class level
    usort($breakdown, fn($a, $b) => $a['class_level'] <=> $b['class_level']);

    return $breakdown;
  }

  /**
   * Get class level name from level number
   */
  protected function getClassLevelName(?int $level): string
  {
    if ($level === null) {
      return 'N/A';
    }

    // Same level labels the rest of the app uses (Classes::level_name).
    $name = (new Classes(['level' => $level]))->level_name;

    return $name !== 'Unknown' ? $name : "Level {$level}";
  }

  /**
   * Generate breakdown by term
   */
  protected function generateTermBreakdown(Collection $components, int $schoolId): array
  {
    $grouped = $components->groupBy('term_id');
    $total = $components->sum('amount');

    // Get term names
    $terms = Term::where('school_id', $schoolId)
      ->get(['id', 'type', 'academic_year', 'start_date'])
      ->mapWithKeys(fn($t) => [$t->id => trim($t->type . ' ' . ($t->academic_year ?: optional($t->start_date)->format('Y')))])
      ->toArray();

    $breakdown = [];
    foreach ($grouped as $termId => $items) {
      $termTotal = $items->sum('amount');
      $breakdown[] = [
        'term_id' => $termId,
        'term_name' => $terms[$termId] ?? "Term {$termId}",
        'total_amount' => $termTotal,
        'formatted_amount' => 'UGX ' . number_format($termTotal),
        'percentage' => $total > 0 ? round(($termTotal / $total) * 100, 1) : 0,
        'components_count' => $items->count(),
        'type_distribution' => $items->groupBy('type')->map->sum('amount')->toArray(),
      ];
    }

    return $breakdown;
  }

  /**
   * Calculate summary statistics
   */
  protected function calculateSummary(Collection $components, array $typeBreakdown): array
  {
    $total = $components->sum('amount');
    $structureIds = $components->pluck('fees_structure_id')->unique();

    return [
      'total_amount' => $total,
      'formatted_total' => 'UGX ' . number_format($total),
      'total_components' => $components->count(),
      'total_structures' => $structureIds->count(),
      'unique_types' => count($typeBreakdown),
      'average_component_amount' => $components->count() > 0
        ? round($total / $components->count())
        : 0,
      'highest_type' => !empty($typeBreakdown) ? $typeBreakdown[0] : null,
      'lowest_type' => !empty($typeBreakdown) ? end($typeBreakdown) : null,
      'mandatory_components' => $components->where('is_mandatory', true)->count(),
      'optional_components' => $components->where('is_mandatory', false)->count(),
    ];
  }

  /**
   * Format detailed components for display
   */
  protected function formatDetailedComponents(Collection $components): array
  {
    return $components->map(function ($component) {
      return [
        'id' => $component->id,
        'name' => $component->name,
        'type' => $component->type,
        'type_label' => FeeComponent::TYPES[$component->type] ?? ucfirst($component->type),
        'amount' => $component->amount,
        'formatted_amount' => 'UGX ' . number_format($component->amount),
        'is_mandatory' => $component->is_mandatory,
        'class_level' => $component->class_level,
        'class_name' => $this->getClassLevelName($component->class_level === null ? null : (int) $component->class_level),
        'icon' => FeeComponent::TYPE_ICONS[$component->type] ?? 'bx-money',
        'scholar_type' => $component->scholar_type,
        'term_id' => $component->term_id,
        'year' => $component->year,
        'color' => FeeComponent::TYPE_COLORS[$component->type] ?? '#6b7280',
      ];
    })->toArray();
  }

  /**
   * Generate charts data
   */
  protected function generateCharts(array $typeBreakdown, array $classBreakdown): array
  {
    // Pie chart for type distribution
    $pieChart = [
      'type' => 'pie',
      'title' => 'Fee Distribution by Type',
      'labels' => array_column($typeBreakdown, 'label'),
      'data' => array_column($typeBreakdown, 'total_amount'),
      'colors' => array_column($typeBreakdown, 'color'),
      'percentages' => array_column($typeBreakdown, 'percentage'),
    ];

    // Bar chart for class distribution
    $barChart = [
      'type' => 'bar',
      'title' => 'Fee Distribution by Class',
      'labels' => array_column($classBreakdown, 'class_name'),
      'data' => array_column($classBreakdown, 'total_amount'),
    ];

    return [
      'pie' => $pieChart,
      'bar' => $barChart,
    ];
  }

  /**
   * Get quick summary for dashboard widget
   *
   * @param int|null $termId
   * @return array
   */
  public function getDashboardSummary(?int $termId = null): array
  {
    $schoolId = auth()->user()->school_id;
    $cacheKey = "fee_type_dashboard_{$schoolId}_{$termId}";

    return Cache::remember($cacheKey, now()->addHours(1), function () use ($schoolId, $termId) {
      $breakdown = FeeComponent::getTypeBreakdownForSchool($schoolId, $termId);
      $total = $breakdown->sum('total_amount');

      return [
        'breakdown' => $breakdown->take(6)->map(function ($item) use ($total) {
          $item['percentage'] = $total > 0 ? round(($item['total_amount'] / $total) * 100, 1) : 0;
          return $item;
        })->toArray(),
        'total' => $total,
        'formatted_total' => 'UGX ' . number_format($total),
        'types_count' => $breakdown->count(),
      ];
    });
  }

  /**
   * Clear report cache for a school
   */
  public function clearCache(?int $schoolId = null): void
  {
    $schoolId = $schoolId ?? auth()->user()->school_id;

    // Clear all cached reports for this school
    Cache::forget("fee_type_dashboard_{$schoolId}_");

    // Note: In production, you might want to use cache tags for more efficient invalidation
  }
}
