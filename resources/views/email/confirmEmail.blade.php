@component('mail::message')
  # Thanks for your registration

  Please confirm your email address to activate your account.

  @component('mail::button', ['url' => $verificationUrl])
    Confirm Email
  @endcomponent

  Thanks,<br>
  {{ config('app.name') }}
@endcomponent
