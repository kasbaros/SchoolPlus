@extends('layouts/blankLayout')

@section('title', 'Register Basic - Pages')

@section('content')
  <main class="sp-page sp-auth">

    <div class="sp-auth-card is-wide">
      <div class="sp-auth-brand">
        <span>@include('_partials.macros', ["width"=>180, "withbg"=>'var(--bs-primary)'])</span>
      </div>
      <h1 class="sp-auth-title">Complete your registration</h1>
      <p class="sp-auth-lede">{{ __('Please complete your account setup to accept the invitation.') }}</p>

      <form method="POST" action="{{ route('invitation.register', $invitation->token) }}"
            class="sp-auth-form needs-validation" novalidate>
        @csrf

        <div class="sp-grid">
          <div class="sp-fld">
            <label for="first_name">First name <span class="req">*</span></label>
            <input id="first_name" class="sp-ctl @if($errors->has('first_name')) is-bad @endif" type="text"
                   name="first_name" value="{{ old('first_name') }}" placeholder="John" autocomplete="given-name" required autofocus>
            @foreach ($errors->get('first_name') as $message)
              <p class="sp-err">{{ $message }}</p>
            @endforeach
          </div>
          <div class="sp-fld">
            <label for="last_name">Last name <span class="req">*</span></label>
            <input id="last_name" class="sp-ctl @if($errors->has('last_name')) is-bad @endif" type="text"
                   name="last_name" value="{{ old('last_name') }}" placeholder="Doe" autocomplete="family-name" required>
            @foreach ($errors->get('last_name') as $message)
              <p class="sp-err">{{ $message }}</p>
            @endforeach
          </div>
          <div class="sp-fld full">
            <label for="email">Email</label>
            <input id="email" class="sp-ctl" type="email" value="{{ $email }}" disabled>
            <p class="sp-hint">The invitation was sent to this address.</p>
          </div>
          <div class="sp-fld">
            <label for="password">Password <span class="req">*</span></label>
            <div class="sp-pw form-password-toggle">
              <input id="password" class="sp-ctl @if($errors->has('password')) is-bad @endif" type="password"
                     name="password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" autocomplete="new-password" required>
              <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
            </div>
            @foreach ($errors->get('password') as $message)
              <p class="sp-err">{{ $message }}</p>
            @endforeach
          </div>
          <div class="sp-fld">
            <label for="password_confirmation">Confirm password <span class="req">*</span></label>
            <div class="sp-pw form-password-toggle">
              <input id="password_confirmation" class="sp-ctl" type="password"
                     name="password_confirmation" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" autocomplete="new-password" required>
              <i class="bx bx-hide" role="button" aria-label="Show or hide password"></i>
            </div>
          </div>
        </div>

        <hr class="sp-auth-sep">
        <h2 class="sp-auth-sub">Additional information</h2>

        <div class="sp-grid">
          <div class="sp-fld">
            <span class="lab">Gender <span class="opt">optional</span></span>
            <div class="sp-radios" role="radiogroup" aria-label="Gender">
              <label for="male"><input type="radio" name="gender" id="male" value="male" @checked(old('gender') === 'male')> Male</label>
              <label for="female"><input type="radio" name="gender" id="female" value="female" @checked(old('gender') === 'female')> Female</label>
            </div>
          </div>
          <div class="sp-fld">
            <label for="phone_number">Phone <span class="opt">optional</span></label>
            <input id="phone_number" class="sp-ctl" type="tel" name="phone_number" value="{{ old('phone_number') }}"
                   placeholder="+256 700 000000" autocomplete="tel">
          </div>
          <div class="sp-fld">
            <label for="date_of_birth">Date of birth <span class="req">*</span></label>
            <input id="date_of_birth" class="sp-ctl" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" required>
          </div>
          <div class="sp-fld full">
            <label for="address">Address <span class="opt">optional</span></label>
            <textarea id="address" name="address" class="sp-ctl" rows="2"
                      placeholder="Plot 12, Kampala Road, Kampala">{{ old('address') }}</textarea>
          </div>
        </div>

        <button type="submit" class="sp-button sp-go">{{ __('Complete registration') }}</button>
      </form>
    </div>
  </main>

  @push('scripts')
    <script>
      document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
          const input = this.parentNode.querySelector('input');
          const icon = this.querySelector('i');
          const newType = input.type === 'password' ? 'text' : 'password';
          input.type = newType;
          icon.classList.toggle('fa-eye-slash');
        });
      });
    </script>
  @endpush

@endsection
