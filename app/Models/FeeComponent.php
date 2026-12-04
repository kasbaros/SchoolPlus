<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class FeeComponent extends Model
{
  use HasFactory;

  /**
   * Available component types with labels
   */
  public const TYPES = [
    'tuition' => 'Tuition',
    'boarding' => 'Boarding',
    'transport' => 'Transport',
    'meals' => 'Meals',
    'uniform' => 'Uniform',
    'development' => 'Development',
    'activity' => 'Activity',
    'examination' => 'Examination',
    'material' => 'Material',
    'medical' => 'Medical',
    'ict' => 'ICT',
    'library' => 'Library',
    'other' => 'Other',
  ];
  /**
   * Type colors for UI display
   */
  public const TYPE_COLORS = [
    'tuition' => '#4f46e5',      // Indigo
    'boarding' => '#7c3aed',     // Violet
    'transport' => '#2563eb',    // Blue
    'meals' => '#16a34a',        // Green
    'uniform' => '#ca8a04',      // Yellow
    'development' => '#dc2626',  // Red
    'activity' => '#0891b2',     // Cyan
    'examination' => '#c026d3',  // Fuchsia
    'material' => '#ea580c',     // Orange
    'medical' => '#e11d48',      // Rose
    'ict' => '#0d9488',          // Teal
    'library' => '#8b5cf6',      // Purple
    'other' => '#6b7280',        // Gray
  ];
  /**
   * Type icons (BoxIcons) for UI display
   */
  public const TYPE_ICONS = [
    'tuition' => 'bx-book-open',
    'boarding' => 'bx-home',
    'transport' => 'bx-bus',
    'meals' => 'bx-restaurant',
    'uniform' => 'bx-closet',
    'development' => 'bx-building',
    'activity' => 'bx-football',
    'examination' => 'bx-edit',
    'material' => 'bx-book',
    'medical' => 'bx-plus-medical',
    'ict' => 'bx-laptop',
    'library' => 'bx-library',
    'other' => 'bx-dots-horizontal-rounded',
  ];
  protected $fillable = [
    'fees_structure_id',
    'school_id',
    'name',
    'type',
    'amount',
    'is_mandatory',
    'is_refundable',
    'description',
    'sort_order',
  ];
  protected $casts = [
    'amount' => 'decimal:2',
    'is_mandatory' => 'boolean',
    'is_refundable' => 'boolean',
    'sort_order' => 'integer',
  ];

  /**
   * Get all types as options for dropdowns
   */
  public static function getTypeOptions(): array
  {
    return self::TYPES;
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  /**
   * Get type breakdown totals for a school (for reports)
   *
   * @param int $schoolId
   * @param int|null $termId Optional term filter
   * @return Collection
   */
  public static function getTypeBreakdownForSchool(int $schoolId, ?int $termId = null): Collection
  {
    $query = self::query()
      ->selectRaw('type, SUM(amount) as total_amount, COUNT(*) as component_count')
      ->where('school_id', $schoolId)
      ->groupBy('type')
      ->orderByDesc('total_amount');

    if ($termId) {
      $query->whereHas('feesStructure', function ($q) use ($termId) {
        $q->where('term_id', $termId);
      });
    }

    return $query->get()->map(function ($item) {
      return [
        'type' => $item->type,
        'label' => self::TYPES[$item->type] ?? ucfirst($item->type),
        'color' => self::TYPE_COLORS[$item->type] ?? '#6b7280',
        'icon' => self::TYPE_ICONS[$item->type] ?? 'bx-dots-horizontal-rounded',
        'total_amount' => (float)$item->total_amount,
        'formatted_amount' => 'UGX ' . number_format($item->total_amount),
        'component_count' => $item->component_count,
      ];
    });
  }

  /**
   * Get type breakdown for a specific fees structure
   *
   * @param int $feesStructureId
   * @return Collection
   */
  public static function getBreakdownForStructure(int $feesStructureId): Collection
  {
    return self::where('fees_structure_id', $feesStructureId)
      ->orderBy('sort_order')
      ->orderBy('name')
      ->get();
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  /**
   * Calculate total for a fees structure from components
   *
   * @param int $feesStructureId
   * @return float
   */
  public static function calculateStructureTotal(int $feesStructureId): float
  {
    return (float)self::where('fees_structure_id', $feesStructureId)
      ->sum('amount');
  }

  /**
   * Boot the model
   */
  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  /**
   * Get the fees structure this component belongs to
   */
  public function feesStructure(): BelongsTo
  {
    return $this->belongsTo(FeesStructure::class, 'fees_structure_id');
  }

  /**
   * Get the school this component belongs to
   */
  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  // =========================================================================
  // STATIC HELPERS
  // =========================================================================

  /**
   * Get the human-readable type label
   */
  public function getTypeLabelAttribute(): string
  {
    return self::TYPES[$this->type] ?? ucfirst($this->type);
  }

  /**
   * Get the type color for UI
   */
  public function getTypeColorAttribute(): string
  {
    return self::TYPE_COLORS[$this->type] ?? '#6b7280';
  }

  /**
   * Get the type icon for UI
   */
  public function getTypeIconAttribute(): string
  {
    return self::TYPE_ICONS[$this->type] ?? 'bx-dots-horizontal-rounded';
  }

  /**
   * Get formatted amount
   */
  public function getFormattedAmountAttribute(): string
  {
    return 'UGX ' . number_format($this->amount);
  }

  public function collectedAmount(int $termId): float
  {
    return $this->allocations()
      ->where('term_id', $termId)
      ->sum('amount');
  }

  public function allocations(): HasMany
  {
    return $this->hasMany(PaymentAllocation::class);
  }
}
