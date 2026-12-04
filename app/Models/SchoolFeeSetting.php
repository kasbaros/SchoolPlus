<?php

// app/Models/SchoolFeeSetting.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolFeeSetting extends Model
{
  public const DEFAULT_ALLOCATION_ORDER = [
    'tuition',
    'boarding',
    'meals',
    'transport',
    'uniform',
    'exam',
    'development',
    'activity',
    'pta',
    'books',
    'other',
  ];
  protected $fillable = [
    'school_id',
    'allocation_method',
    'allocation_order',
    'allow_partial_component_payment',
    'auto_allocate_on_payment',
  ];

  // Default allocation order if none set
  protected $casts = [
    'allocation_order' => 'array',
    'allow_partial_component_payment' => 'boolean',
    'auto_allocate_on_payment' => 'boolean',
  ];

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function getEffectiveAllocationOrder(): array
  {
    return $this->allocation_order ?? self::DEFAULT_ALLOCATION_ORDER;
  }
}
