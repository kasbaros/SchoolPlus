<?php

namespace App\Casts;

use App\Helpers\SafeDate;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Safe DateTime Cast
 *
 * Safely casts datetime values, handling empty strings and invalid formats
 * without throwing DateMalformedStringException (PHP 8.3+)
 *
 * Usage in model:
 *   protected $casts = [
 *       'published_at' => SafeDateTimeCast::class,
 *   ];
 */
class SafeDateTimeCast implements CastsAttributes
{
  /**
   * Cast the given value (from database to PHP)
   *
   * @param Model $model
   * @param string $key
   * @param mixed $value
   * @param array $attributes
   * @return Carbon|null
   */
  public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
  {
    if (empty($value) || $value === '0000-00-00 00:00:00') {
      return null;
    }

    return SafeDate::parse($value);
  }

  /**
   * Prepare the given value for storage (from PHP to database)
   *
   * @param Model $model
   * @param string $key
   * @param mixed $value
   * @param array $attributes
   * @return string|null
   */
  public function set(Model $model, string $key, mixed $value, array $attributes): ?string
  {
    // Handle empty strings, null, and whitespace
    if ($value === null || $value === '' || (is_string($value) && trim($value) === '')) {
      return null;
    }

    // If already a Carbon/DateTime instance
    if ($value instanceof DateTimeInterface) {
      return $value->format('Y-m-d H:i:s');
    }

    // Use SafeDate to parse the value
    $parsed = SafeDate::parse($value);

    return $parsed?->format('Y-m-d H:i:s');
  }
}
