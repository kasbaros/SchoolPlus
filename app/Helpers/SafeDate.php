<?php

namespace App\Helpers;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use DateMalformedStringException;
use DateTime;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Safe Date Parsing Helper
 *
 * Handles date parsing safely to prevent DateMalformedStringException in PHP 8.3+
 * and provides consistent date handling across the application.
 */
class SafeDate
{
  /**
   * Check if a value is a valid date
   *
   * @param mixed $value
   * @param string|null $format Optional format to check against
   * @return bool
   */
  public static function isValid(mixed $value, ?string $format = null): bool
  {
    if (empty($value)) {
      return false;
    }

    try {
      if ($format) {
        $date = Carbon::createFromFormat($format, $value);
        // Verify the format was parsed correctly
        return $date && $date->format($format) === $value;
      }

      Carbon::parse($value);
      return true;

    } catch (InvalidFormatException|DateMalformedStringException|Exception $e) {
      return false;
    }
  }

  /**
   * Safely parse a date and format it
   * Returns null or default string if parsing fails
   *
   * @param mixed $value The date value to parse
   * @param string $outputFormat The format to output (e.g., 'Y-m-d', 'M d, Y')
   * @param string|null $inputFormat Optional input format
   * @param string|null $default Default string if parsing fails
   * @return string|null
   */
  public static function format(mixed $value, string $outputFormat = 'Y-m-d', ?string $inputFormat = null, ?string $default = null): ?string
  {
    $date = self::parse($value, $inputFormat);

    if ($date) {
      return $date->format($outputFormat);
    }

    return $default;
  }

  /**
   * Safely parse a date string to Carbon instance
   * Returns null if parsing fails instead of throwing exception
   *
   * @param mixed $value The date value to parse
   * @param string|null $format Optional format for createFromFormat
   * @param mixed $default Default value if parsing fails (null by default)
   * @return Carbon|null
   */
  public static function parse(mixed $value, ?string $format = null, mixed $default = null): ?Carbon
  {
    // Return null for empty/null values
    if (empty($value) || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
      return $default instanceof Carbon ? $default : ($default ? Carbon::parse($default) : null);
    }

    // If already a Carbon instance, return it
    if ($value instanceof Carbon) {
      return $value;
    }

    // If it's a DateTime instance, convert to Carbon
    if ($value instanceof DateTime) {
      return Carbon::instance($value);
    }

    // Try to parse the value
    try {
      if ($format) {
        $result = Carbon::createFromFormat($format, $value);
        // createFromFormat can return false
        return $result ?: $default;
      }

      return Carbon::parse($value);

    } catch (InvalidFormatException|DateMalformedStringException|Exception $e) {
      // Log the error for debugging but don't throw
      Log::debug('SafeDate: Failed to parse date', [
        'value' => $value,
        'format' => $format,
        'error' => $e->getMessage(),
      ]);

      return $default instanceof Carbon ? $default : ($default ? Carbon::parse($default) : null);
    }
  }

  /**
   * Safely get the age from a date of birth
   *
   * @param mixed $dateOfBirth
   * @return int|null
   */
  public static function age(mixed $dateOfBirth): ?int
  {
    $date = self::parse($dateOfBirth);

    if ($date) {
      return $date->age;
    }

    return null;
  }

  /**
   * Safely calculate difference in days between two dates
   *
   * @param mixed $startDate
   * @param mixed $endDate
   * @param bool $absolute Return absolute value
   * @return int|null
   */
  public static function diffInDays(mixed $startDate, mixed $endDate = null, bool $absolute = true): ?int
  {
    $start = self::parse($startDate);
    $end = self::parse($endDate) ?? Carbon::now();

    if ($start && $end) {
      return $absolute ? abs($start->diffInDays($end)) : $start->diffInDays($end);
    }

    return null;
  }

  /**
   * Safely create a Carbon instance from Unix timestamp
   *
   * @param int|string|null $timestamp
   * @return Carbon|null
   */
  public static function fromTimestamp(int|string|null $timestamp): ?Carbon
  {
    if (empty($timestamp) || !is_numeric($timestamp)) {
      return null;
    }

    try {
      return Carbon::createFromTimestamp((int)$timestamp);
    } catch (Exception $e) {
      return null;
    }
  }

  /**
   * Convert a value to a database-safe date string (Y-m-d)
   * Returns null for invalid dates instead of throwing
   *
   * @param mixed $value
   * @return string|null
   */
  public static function toDateString(mixed $value): ?string
  {
    return self::format($value, 'Y-m-d');
  }

  /**
   * Convert a value to a database-safe datetime string (Y-m-d H:i:s)
   * Returns null for invalid dates instead of throwing
   *
   * @param mixed $value
   * @return string|null
   */
  public static function toDateTimeString(mixed $value): ?string
  {
    return self::format($value, 'Y-m-d H:i:s');
  }

  /**
   * Clean a date input value before saving to database
   * Converts empty strings to null and validates format
   *
   * @param mixed $value
   * @param string $expectedFormat Expected input format
   * @return string|null Returns Y-m-d format string or null
   */
  public static function cleanForDatabase(mixed $value, string $expectedFormat = 'Y-m-d'): ?string
  {
    // Convert empty/whitespace to null
    if (is_string($value)) {
      $value = trim($value);
    }

    if (empty($value) || $value === '' || $value === '0000-00-00') {
      return null;
    }

    $date = self::parse($value, $expectedFormat);

    if ($date) {
      return $date->format('Y-m-d');
    }

    // Try without format as fallback
    $date = self::parse($value);
    return $date?->format('Y-m-d');
  }
}
