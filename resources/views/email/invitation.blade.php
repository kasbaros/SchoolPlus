@component('mail::message')
  # You're Invited to Join SchoolPlus

  You have been invited to join SchoolPlus as a teacher. Click the button below to accept the invitation and create your account.

  @component('mail::button', ['url' => $acceptUrl])
    Accept Invitation
  @endcomponent

  This invitation will expire on {{ $expiresAt }}.

  Thanks,<br>
  {{ config('app.name') }}

  @component('mail::subcopy')
    If you're having trouble clicking the "Accept Invitation" button, copy and paste this URL into your web browser: {{ $acceptUrl }}
  @endcomponent
@endcomponent
