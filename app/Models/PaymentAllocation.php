<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAllocation extends Model
{
  protected $fillable = [
    'statement_id',
    'fee_component_id',
    'student_id',
    'term_id',
    'school_id',
    'amount',
    'allocation_type',
  ];

  protected $casts = [
    'amount' => 'decimal:2',
  ];

  public function statement(): BelongsTo
  {
    return $this->belongsTo(StudentStatement::class, 'statement_id');
  }

  public function feeComponent(): BelongsTo
  {
    return $this->belongsTo(FeeComponent::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function term(): BelongsTo
  {
    return $this->belongsTo(Term::class);
  }
}
