<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TermFeesHistory extends Model
{
  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  protected $table = 'term_fees_history';

  protected $fillable = [
    'student_id',
    'school_id',
    'term_id',
    'fees_structure_id',
    'amount_paid',
    'amount_due',
    'expected_amount',
    'excess_amount',
    'payment_date'
  ];

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }

  public function feesStructure(): BelongsTo
  {
    return $this->belongsTo(FeesStructure::class);
  }
}
