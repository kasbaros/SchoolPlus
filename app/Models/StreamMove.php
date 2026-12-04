<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student moved from one stream to another at the same level. */
class StreamMove extends Model
{
  public const REASONS = [
    'balancing' => 'Balancing class sizes',
    'subjects' => 'Subject or results grouping',
    'placement' => 'Wrong placement',
    'parent' => 'Parent request',
    'discipline' => 'Discipline or social reasons',
    'restream' => 'Start-of-year re-streaming',
    'other' => 'Other',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $fillable = [
    'school_id',
    'student_id',
    'from_class_id',
    'to_class_id',
    'level',
    'academic_year',
    'reason',
    'note',
    'subject_changes',
    'moved_by',
    'undone_at',
    'undone_by',
  ];

  protected $casts = [
    'subject_changes' => 'array',
    'undone_at' => 'datetime',
  ];

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class)->withoutGlobalScopes();
  }

  public function fromClass(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'from_class_id')->withoutGlobalScopes();
  }

  public function toClass(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'to_class_id')->withoutGlobalScopes();
  }

  public function mover(): BelongsTo
  {
    return $this->belongsTo(User::class, 'moved_by');
  }

  public function undoer(): BelongsTo
  {
    return $this->belongsTo(User::class, 'undone_by');
  }

  public function getReasonLabelAttribute(): string
  {
    return self::REASONS[$this->reason] ?? ucfirst((string) $this->reason);
  }
}
