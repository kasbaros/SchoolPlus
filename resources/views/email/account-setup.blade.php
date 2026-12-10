@component('mail::message')
@if($existingAccount)
# Set your SchoolPlus password

Hello {{ $name }},

You have a SchoolPlus account at {{ $schoolName }}, but you haven't signed in yet. {{ $addedBy ? $addedBy . ' has' : 'Your school has' }} sent you this link so you can choose your own password. Any password you were given before stops working once you set the new one.
@else
# Welcome to {{ $schoolName }}

Hello {{ $name }},

{{ $addedBy ? $addedBy . ' has' : 'Your school has' }} created a SchoolPlus account for you. Choose a password to start using it.
@endif

@component('mail::button', ['url' => $setupUrl])
Set my password
@endcomponent

**Your sign-in email:** {{ $email }}

The link works once and expires on {{ $expiresAt }}. If it expires, ask your school administrator to send a new one.

After you sign in, SchoolPlus will suggest turning on two-step verification to keep your account safe.

If you weren't expecting this email, you can ignore it. Nothing changes until the password is set.

Thanks,<br>
{{ $schoolName }}

@component('mail::subcopy')
If the button doesn't work, copy this link into your browser: {{ $setupUrl }}
@endcomponent
@endcomponent
