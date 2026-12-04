<?php
//
//namespace App\Models;
//
//use App\Models\Scopes\SchoolScope;
//use Illuminate\Database\Eloquent\Factories\HasFactory;
//use Illuminate\Database\Eloquent\Model;
//use Illuminate\Database\Eloquent\Relations\BelongsTo;
//use Illuminate\Database\Eloquent\Relations\HasMany;
//use Illuminate\Database\Eloquent\SoftDeletes;
//
//class FeesStructure extends Model
//{
//  use HasFactory, SoftDeletes;
//
//  protected $fillable = [
//    'school_id',
//    'term_id',
//    'class_level',
//    'amount',
//    'year',
//    'scholar_type',
//    'scholar_segment'
//  ];
//
//  protected static function booted()
//  {
//    static::addGlobalScope(new SchoolScope);
//  }
//
//  public function school(): BelongsTo
//  {
//    return $this->belongsTo(School::class);
//  }
//
//  public function class(): BelongsTo
//  {
//    return $this->belongsTo(Classes::class, 'class_level', 'level');
//  }
//
//  public function term(): BelongsTo
//  {
//    return $this->belongsTo(Term::class);
//  }
//
//  public function fees(): HasMany
//  {
//    return $this->hasMany(Fees::class);
//  }
//
//  public function getTotalAmountAttribute(): float
//  {
//    return (float)$this->amount;
//  }
//}


namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class FeesStructure extends Model
{
  use HasFactory, SoftDeletes;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'fee-structures'];

  protected $fillable = [
    'school_id',
    'term_id',
    'class_level',
    'amount',
    'year',
    'scholar_type',
    'scholar_segment'
  ];

  protected $casts = [
    'amount' => 'decimal:2',
  ];

  protected static function booted()
  {
    static::addGlobalScope(new SchoolScope);
  }

  // =========================================================================
  // RELATIONSHIPS
  // =========================================================================

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_level', 'level');
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function fees(): HasMany
  {
    return $this->hasMany(Fees::class);
  }

  /**
   * Get the total amount (uses stored amount, which may be manually set or synced from components)
   */
  public function getTotalAmountAttribute(): float
  {
    return (float)$this->amount;
  }

  // =========================================================================
  // ACCESSORS
  // =========================================================================

  /**
   * Get formatted amount for display
   */
  public function getFormattedAmountAttribute(): string
  {
    return 'UGX ' . number_format($this->amount);
  }

  /**
   * Get the number of components
   */
  public function getComponentsCountAttribute(): int
  {
    return $this->components()->count();
  }

  // =========================================================================
  // COMPONENT HELPERS
  // =========================================================================

  /**
   * Get the fee components (breakdown) for this structure
   */
  public function components(): HasMany
  {
    return $this->hasMany(FeeComponent::class, 'fees_structure_id')
      ->orderBy('sort_order')
      ->orderBy('name');
  }

  /**
   * Get components grouped by type
   */
  public function getComponentsByType(): Collection
  {
    return $this->components()
      ->get()
      ->groupBy('type')
      ->map(function ($items, $type) {
        return [
          'type' => $type,
          'label' => FeeComponent::TYPES[$type] ?? ucfirst($type),
          'color' => FeeComponent::TYPE_COLORS[$type] ?? '#6b7280',
          'items' => $items,
          'total' => $items->sum('amount'),
        ];
      });
  }

  /**
   * Replace all components with new set and sync total
   *
   * @param array $componentsData Array of component data arrays
   * @return Collection Created components
   */
  public function replaceComponents(array $componentsData): Collection
  {
    // Delete existing components
    $this->components()->delete();

    // Create new components
    $created = collect();
    foreach ($componentsData as $index => $data) {
      $data['sort_order'] = $data['sort_order'] ?? $index;
      $created->push($this->addComponent($data));
    }

    // Sync total amount
    $this->syncAmountFromComponents();

    return $created;
  }

  /**
   * Add a component to this structure
   *
   * @param array $componentData
   * @return FeeComponent
   */
  public function addComponent(array $componentData): FeeComponent
  {
    $componentData['fees_structure_id'] = $this->id;
    $componentData['school_id'] = $this->school_id;

    return FeeComponent::create($componentData);
  }

  /**
   * Sync the stored amount with the sum of components
   * Call this after adding/updating/removing components
   */
  public function syncAmountFromComponents(): bool
  {
    if (!$this->hasComponents()) {
      return false;
    }

    $total = $this->calculateComponentsTotal();
    $this->amount = $total;
    return $this->save();
  }

  /**
   * Check if this structure has any components defined
   */
  public function hasComponents(): bool
  {
    return $this->components()->exists();
  }

  /**
   * Calculate total from components (not the stored amount)
   */
  public function calculateComponentsTotal(): float
  {
    return (float)$this->components()->sum('amount');
  }

  /**
   * Get a summary of components for display
   */
  public function getComponentsSummary(): array
  {
    $components = $this->components()->get();

    if ($components->isEmpty()) {
      return [
        'has_breakdown' => false,
        'count' => 0,
        'total' => $this->amount,
        'items' => [],
      ];
    }

    return [
      'has_breakdown' => true,
      'count' => $components->count(),
      'total' => $components->sum('amount'),
      'items' => $components->map(fn($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'type' => $c->type,
        'type_label' => $c->type_label,
        'amount' => $c->amount,
        'formatted_amount' => $c->formatted_amount,
        'color' => $c->type_color,
        'icon' => $c->type_icon,
      ])->toArray(),
    ];
  }
}
