<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One saved student import (add or update), kept so the latest can be undone. */
class StudentImport extends Model
{
  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $fillable = [
    'school_id', 'user_id', 'mode', 'file_name', 'term_id',
    'saved_count', 'skipped_count', 'failed_count', 'undone_at', 'undone_by',
  ];

  protected $casts = [
    'undone_at' => 'datetime',
  ];

  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }
}
