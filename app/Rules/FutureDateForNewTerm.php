<?php

namespace App\Rules;

use App\Helpers\SafeDate;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FutureDateForNewTerm implements ValidationRule
{
  public function validate(string $attribute, mixed $value, Closure $fail): void
  {
    $date = SafeDate::parse($value);

    if (!$date) {
      $fail('Invalid date format for :attribute.');
      return;
    }

    if ($date->startOfDay()->lt(Carbon::today()->startOfDay())) {
      $fail('The :attribute must not be earlier than today for new terms.');
    }
  }
}
