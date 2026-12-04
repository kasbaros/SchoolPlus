<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;

class SchoolSubjectSetting extends Model
{
  protected $fillable = ['school_id', 'subject_fees_enabled', 'per_stream_offerings'];

  protected $casts = [
    'subject_fees_enabled' => 'boolean',
    'per_stream_offerings' => 'boolean',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  /** The school's settings row, created with the defaults (everything off) on first use. */
  public static function forSchool(int $schoolId): self
  {
    return static::withoutGlobalScope(SchoolScope::class)->firstOrCreate(['school_id' => $schoolId]);
  }
}
