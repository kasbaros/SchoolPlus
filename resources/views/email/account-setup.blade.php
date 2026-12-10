@component('mail::message')
# Welcome to {{ $schoolName }}

Hello {{ $name }},

{{ $addedBy ? $addedBy . ' has' : 'Your school has' }} created a SchoolPlus account for you. Choose a password to start using it.

@component('mail::button', ['url' => $setupUrl])
Set my password
@endcomponent

**Your sign-in email:** {{ $email }}

The link works once and expires on {{ $expiresAt }}. If it expires, ask your school administrator to send a new one.

After you sign in, SchoolPlus will suggest turning on two-step verification to keep your account safe.

If you weren't expecting this email, you can ignore it. Nothing happens until the password is set.

Thanks,<br>
{{ $schoolName }}

@component('mail::subcopy')
If the button doesn't work, copy this link into your browser: {{ $setupUrl }}
@endcomponent
@endcomponent
