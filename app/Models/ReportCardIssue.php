<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A printed term report: its code is what the card's QR code opens to prove it is genuine. */
class ReportCardIssue extends Model
{
  protected $fillable = ['school_id', 'student_id', 'term_id', 'code', 'summary', 'issued_by', 'issued_at'];

  protected $casts = ['summary' => 'array', 'issued_at' => 'datetime'];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }
}
