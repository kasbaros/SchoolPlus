<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use App\Services\subjects\UnebGrader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultPaper extends Model
{
  protected $fillable = ['school_id', 'result_id', 'paper_no', 'score', 'paper_grade'];

  protected $casts = [
    'paper_no' => 'integer',
    'score' => 'decimal:2',
    'paper_grade' => 'integer',
  ];

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function result(): BelongsTo
  {
    return $this->belongsTo(Result::class);
  }

  public function getPaperLabelAttribute(): string
  {
    return UnebGrader::paperLabel((int) $this->paper_grade);
  }
}
