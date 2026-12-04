@component('mail::message')
  # Setup Assistant Account Created

  Dear Setup Assistant,

  A temporary setup assistant account has been created for **{{ $school->name }}**. This account will help with initial school setup including uploading students, creating classes, configuring terms, and setting up fee structures.

  ## Login Details

  @component('mail::panel')
    **Username:** {{ $username }}
    **Password:** {{ $password }}
    **Expires On:** {{ $expirationDate }}
  @endcomponent

  @component('mail::button', ['url' => $loginUrl])
    Login to System
  @endcomponent

  Please note that this account has limited permissions and will be automatically deactivated once the setup is complete or when it expires on {{ $expirationDate }}, whichever comes first.

  ### Setup Tasks
  - Upload student data
  - Create class structures
  - Set up academic terms
  - Configure fee structures

  If you have any questions or need assistance, please contact our support team.

  Thanks,<br>
  {{ config('app.name') }} Team
@endcomponent
