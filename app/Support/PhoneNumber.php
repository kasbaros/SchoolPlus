<?php

namespace App\Support;

/**
 * One place that turns a phone number as schools type it ("0772 123456", "772123456",
 * "+256 772 123456") into international form. The country comes from
 * services.sms.country_code (SMS_COUNTRY_CODE, default 256 for Uganda).
 * Numbers it cannot read return null instead of being guessed at.
 */
class PhoneNumber
{
  /** "+256772123456", or null when the number can't be read. */
  public static function international(?string $raw, ?string $countryCode = null): ?string
  {
    $cc = preg_replace('/\D/', '', $countryCode ?? (string) config('services.sms.country_code', '256'));
    $raw = trim((string) $raw);
    if ($raw === '' || $cc === '') {
      return null;
    }

    $digits = preg_replace('/\D/', '', $raw);

    if (str_starts_with($raw, '+')) {
      $full = $digits;                                   // already international
    } elseif (str_starts_with($digits, '00')) {
      $full = substr($digits, 2);                        // 00 prefix, e.g. 00256…
    } elseif (str_starts_with($digits, $cc) && strlen($digits) > strlen($cc) + 7) {
      $full = $digits;                                   // 256772… typed without +
    } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
      $full = $cc . substr($digits, 1);                  // local 0772123456
    } elseif (strlen($digits) === 9) {
      $full = $cc . $digits;                             // local without the 0
    } else {
      return null;
    }

    return preg_match('/^\d{10,15}$/', $full) ? '+' . $full : null;
  }

  /** Digits only, as wa.me links want them ("256772123456"), or null. */
  public static function digits(?string $raw, ?string $countryCode = null): ?string
  {
    $number = self::international($raw, $countryCode);
    return $number ? ltrim($number, '+') : null;
  }
}
