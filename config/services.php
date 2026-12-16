<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Third Party Services
  |--------------------------------------------------------------------------
  |
  | This file is for storing the credentials for third party services such
  | as Mailgun, Postmark, AWS and more. This file provides the de facto
  | location for this type of information, allowing packages to have
  | a conventional file to locate the various service credentials.
  |
  */

  'mailgun' => [
    'domain' => env('MAILGUN_DOMAIN'),
    'secret' => env('MAILGUN_SECRET'),
    'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    'scheme' => 'https',
  ],

  'postmark' => [
    'token' => env('POSTMARK_TOKEN'),
  ],

  'ses' => [
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
  ],

  'api_base_url' => env('API_BASE_URL'),

  'twilio' => [
    'sid' => env('TWILIO_SID'),
    'token' => env('TWILIO_TOKEN'),
    'from' => env('TWILIO_FROM'),
  ],

  // Keys outside callers must send in the X-Api-Key header. See App\Http\Middleware\RequireApiKey.
  'api_keys' => [
    'partner' => env('PARTNER_API_KEY'),     // MSACCO bank: student lookup and payments
    'migration' => env('MIGRATION_API_KEY'), // V1 data export; refused while unset
  ],

  'sms' => [
    'driver' => env('SMS_DRIVER', 'log'), // twilio, log, array
    // Country used for local numbers such as 0772 123456 (256 = Uganda). See App\Support\PhoneNumber.
    'country_code' => env('SMS_COUNTRY_CODE', '256'),
    'twilio' => [
      'sid' => env('TWILIO_SID'),
      'token' => env('TWILIO_TOKEN'),
      'from' => env('TWILIO_FROM'),
    ],
  ],

];
