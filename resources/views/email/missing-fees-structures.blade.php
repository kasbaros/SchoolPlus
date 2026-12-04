@component('mail::message')
  # Missing Fees Structures Email

  Dear {{ $user->name }},

  Your school has not set up fees structures for the new term. This is preventing the students from being transferred to the next term and allocated the appropriate fees amounts.
  Please login into your school's account and make sure you set the fees structures for the new approaching or already approached term.

  Details are below:
  <ul>
    @foreach ($missingStructures as $missing)
      <li>
        Class Level: {{ $missing['class_level'] }},
        Type: {{ $missing['scholar_type'] }},
        Segment: {{ $missing['scholar_segment'] }}
      </li>
    @endforeach
  </ul>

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
