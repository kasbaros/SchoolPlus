@component('mail::message')
  # Welcome to Our School Platform

  Dear {{ $school->name }},

  Your school has been successfully onboarded. Here are your credentials:

  @component('mail::panel')
    - **Email:** {{ $school->email }}
    - **Temporary Password:** {{ $tempPassword }}
  @endcomponent

  Please click the button below to set up your admin account and configure 2FA:

  @component('mail::button', ['url' => route('admin.setup', ['token' => $verifyToken])])
    Set Up Account
  @endcomponent

  Please note, the link above will expire on **{{ $expiration }}**. Be sure to complete your account setup before then. Once your account is activated, you can access the system using the link below:

  @component('mail::button', ['url' => url('/')])
    Access the System
  @endcomponent

  If you did not request this onboarding, please disregard this email.

  Thanks,<br>
  {{ config('app.name') }}
@endcomponent
