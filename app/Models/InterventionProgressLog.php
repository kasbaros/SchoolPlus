<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterventionProgressLog extends Model
{
  use HasFactory;

  protected $fillable = [
    'intervention_id',
    'log_date',
    'log_type',
    'notes',
    'performance_score',
    'data',
    'logged_by',
  ];

  protected $casts = [
    'log_date' => 'date',
    'data' => 'array',
    'performance_score' => 'decimal:2',
  ];



  public function intervention(): BelongsTo
  {
    return $this->belongsTo(AcademicIntervention::class, 'intervention_id');
  }

  public function loggedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'logged_by');
  }



  public function scopeForIntervention($query, $interventionId)
  {
    return $query->where('intervention_id', $interventionId);
  }

  public function scopeByType($query, $type)
  {
    return $query->where('log_type', $type);
  }

  public function scopeRecent($query, $days = 30)
  {
    return $query->where('log_date', '>=', now()->subDays($days));
  }



  public function getLogTypeBadgeClassAttribute(): string
  {
    return match ($this->log_type) {
      'progress_update' => 'bg-primary',
      'milestone_reached' => 'bg-success',
      'strategy_change' => 'bg-warning',
      'resource_added' => 'bg-info',
      'review_meeting' => 'bg-secondary',
      'other' => 'bg-light text-dark',
      default => 'bg-secondary'
    };
  }

  public function getFormattedLogDateAttribute(): string
  {
    return $this->log_date->format('M d, Y');
  }
}
