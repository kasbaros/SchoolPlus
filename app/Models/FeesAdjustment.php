<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeesAdjustment extends Model
{
  use HasFactory;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'fee-adjustments', 'needs_user' => true];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $table = 'fee_adjustments';

  protected $fillable = [
    'student_id',
    'fee_name',
    'amount',
    'adjustment_type',
    'school_id',
  ];

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class, 'school_id');
  }
}
