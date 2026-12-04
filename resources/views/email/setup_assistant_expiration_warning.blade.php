@component('mail::message')
  # Setup Assistant Expiration Warning

  Dear Administrator,

  The setup assistant account for **{{ $schoolName }}** (username: **{{ $assistantUsername }}**) is set to expire on **{{ $expirationDate }}**.

  Please ensure all setup tasks are completed before this date, or contact support to extend access if needed.

  **Pending Tasks:**
  @foreach ($setupProgress->getPendingTasks() as $task)
    - {{ $task }}
  @endforeach

  Thank you,
  Your School System Team

  @component('mail::button', ['url' => config('app.url') . '/support'])
    Contact Support
  @endcomponent
@endcomponent
