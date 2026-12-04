<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeesAuditLog extends Model
{
  protected $fillable = [
    'school_id',
    'student_id',
    'term_id',
    'statement_id',
    'operation_type',
    'issue_type',
    'reference',
    'old_balance',
    'new_balance',
    'old_amount',
    'new_amount',
    'description',
    'metadata',
    'was_auto_fixed',
    'was_dry_run',
    'performed_by',
    'performed_via',
    'performed_at',
  ];

  protected $casts = [
    'metadata' => 'array',
    'was_auto_fixed' => 'boolean',
    'was_dry_run' => 'boolean',
    'performed_at' => 'datetime',
  ];

  /**
   * Get summary of operations by type
   */
  public static function operationSummary(array $filters = [])
  {
    $query = self::query();

    if (isset($filters['school_id'])) {
      $query->where('school_id', $filters['school_id']);
    }

    if (isset($filters['from_date'])) {
      $query->where('performed_at', '>=', $filters['from_date']);
    }

    if (isset($filters['to_date'])) {
      $query->where('performed_at', '<=', $filters['to_date']);
    }

    return $query->selectRaw('
                operation_type,
                issue_type,
                COUNT(*) as count,
                SUM(CASE WHEN was_auto_fixed THEN 1 ELSE 0 END) as auto_fixed_count,
                SUM(CASE WHEN was_dry_run THEN 1 ELSE 0 END) as dry_run_count
            ')
      ->groupBy('operation_type', 'issue_type')
      ->get();
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function statement(): BelongsTo
  {
    return $this->belongsTo(StudentStatement::class);
  }

  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class, 'performed_by');
  }

  /**
   * Scope to get logs for a specific operation
   */
  public function scopeOperation($query, string $operationType)
  {
    return $query->where('operation_type', $operationType);
  }

  /**
   * Scope to get logs for a specific issue type
   */
  public function scopeIssueType($query, string $issueType)
  {
    return $query->where('issue_type', $issueType);
  }

  /**
   * Scope to get recent logs
   */
  public function scopeRecent($query, int $hours = 24)
  {
    return $query->where('performed_at', '>=', now()->subHours($hours));
  }

  /**
   * Scope to get auto-fixed issues
   */
  public function scopeAutoFixed($query)
  {
    return $query->where('was_auto_fixed', true);
  }
}
