<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeBoundary extends Model
{
  use HasFactory;

  protected $fillable = [
    'grading_scale_id',
    'grade',
    'grade_label',
    'min_score',
    'max_score',
    'points',
    'competency_descriptor',
    'color',
    'sort_order',
  ];

  protected $casts = [
    'min_score' => 'decimal:2',
    'max_score' => 'decimal:2',
    'points' => 'integer',
    'sort_order' => 'integer',
  ];

  // ==========================================
  // RELATIONSHIPS
  // ==========================================

  public function gradingScale(): BelongsTo
  {
    return $this->belongsTo(GradingScale::class);
  }

  // ==========================================
  // ACCESSORS
  // ==========================================

  public function getScoreRangeAttribute(): string
  {
    return number_format($this->min_score, 0) . ' - ' . number_format($this->max_score, 0);
  }

  public function getDisplayNameAttribute(): string
  {
    if ($this->grade_label) {
      return "{$this->grade} ({$this->grade_label})";
    }
    return $this->grade;
  }

  // ==========================================
  // HELPER METHODS
  // ==========================================

  /**
   * Check if a score falls within this boundary
   */
  public function containsScore(float $score): bool
  {
    return $score >= $this->min_score && $score <= $this->max_score;
  }
}
