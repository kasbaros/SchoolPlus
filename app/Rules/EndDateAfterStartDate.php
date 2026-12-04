<?php

namespace App\Rules;

use App\Helpers\SafeDate;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EndDateAfterStartDate implements ValidationRule
{
  public function __construct(
    protected string $startDate
  )
  {
  }

  public function validate(string $attribute, mixed $value, Closure $fail): void
  {
    $endDate = SafeDate::parse($value);
    $startDate = SafeDate::parse($this->startDate);

    if (!$endDate || !$startDate) {
      $fail('Invalid date format provided.');
      return;
    }

    if ($endDate->lt($startDate)) {
      $fail('The end date must be after or equal to the start date.');
    }
  }
}
