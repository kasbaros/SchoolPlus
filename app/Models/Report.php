<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Report extends Model
{
  use LogsActivity;

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $fillable = [
    'school_id', 'user_id', 'type', 'filters', 'export_format', 'file_path', 'status', 'generated_at',
  ];

  protected $casts = [
    'filters' => 'array',
    'generated_at' => 'datetime',
  ];

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()
      ->logOnly(['type', 'filters', 'status'])
      ->useLogName('report');
  }
}
