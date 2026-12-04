@component('mail::message')
  # Two-Factor Authentication Reset

  You have requested to reset your Two-Factor Authentication. Click the button below to proceed:

  @component('mail::button', ['url' => route('2fa.reset', ['token' => $token])])
    Reset 2FA
  @endcomponent

  If you did not request this reset, no further action is required.

  Thanks,<br>
  {{ config('app.name') }}
@endcomponent
