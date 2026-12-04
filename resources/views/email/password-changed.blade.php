@component('mail::message')
  # Password Change Notification

  Dear {{ $user->name }},

  Your account password has been changed successfully. If you did not initiate this request, please take the following actions immediately:

  @component('mail::panel')
    - **Check your account activity**: Look for any suspicious activity and report it.
    - **Contact Support**: Reach out to our support team at [support.msacco-schoolfees@fltug.com](mailto:support.msacco-schoolfees@fltug.com).
    - **Reset Password**: Use the password reset option to secure your account again.
  @endcomponent

  If this was you, you can safely ignore this message.

  Thanks,<br>
  {{ config('app.name') }}

  @component('mail::button', ['url' => url('/')])
    Access the System
  @endcomponent

@endcomponent
