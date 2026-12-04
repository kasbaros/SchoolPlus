@component('mail::message')
  # Two-Factor Authentication Setup

  Dear {{ $user->name }},

  You have selected to use an email-based two-factor authentication (2FA). Here is your verification code:

  @component('mail::panel')
    **Verification Code:** {{ $code }}
  @endcomponent

  Please use this verification code to complete your 2FA setup. If you did not request this, please disregard this email.

  @isset($additionalInstructions)
    {{ $additionalInstructions }}
  @endisset

  Thanks,<br>
  {{ config('app.name') }}
@endcomponent
