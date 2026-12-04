@section('content')
  <main class="sp-page sp-auth">
    <div class="sp-auth-card">
      <h1 class="sp-auth-title">{{ __('Request 2FA Reset') }}</h1>
      <p class="sp-auth-lede">Lost access to your second factor? Ask for a reset and we'll email you the next steps.</p>
      <form class="sp-auth-form" method="POST" action="{{ route('2fa.reset.request') }}">
        @csrf
        <button type="submit" class="sp-button sp-go">Request 2FA reset</button>
      </form>
    </div>
  </main>
@endsection
