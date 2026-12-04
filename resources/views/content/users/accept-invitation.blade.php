@extends('layouts/contentNavbarLayout')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
  <div class="sp-page" style="max-width: 760px;">
    <x-sp.page-header eyebrow="Invitation" :title="__('Accept Invitation')" lede="Fill in your details to finish setting up your account." />

    <x-sp.box :title="__('Your details')" id="invDetailsH">
      <form method="POST" action="{{ route('invitation.register', $invitation->token) }}">
        @csrf

        <div class="sp-grid">
          <div class="sp-fld full">
            <label for="email">{{ __('Email Address') }}</label>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email"
                   value="{{ $email }}" required autocomplete="email" readonly>
          </div>

          <div class="sp-fld full">
            <label for="name">{{ __('Name') }} <span class="req" aria-hidden="true">*</span></label>
            <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name"
                   value="{{ old('name') }}" required autocomplete="name" autofocus>
            @error('name')
            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
          </div>

          <div class="sp-fld">
            <label for="password">{{ __('Password') }} <span class="req" aria-hidden="true">*</span></label>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                   name="password" required autocomplete="new-password">
            @error('password')
            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
          </div>

          <div class="sp-fld">
            <label for="password-confirm">{{ __('Confirm Password') }} <span class="req" aria-hidden="true">*</span></label>
            <input id="password-confirm" type="password" class="form-control" name="password_confirmation"
                   required autocomplete="new-password">
          </div>

          <div class="sp-fld">
            <label for="gender">{{ __('Gender') }} <span class="req" aria-hidden="true">*</span></label>
            <select id="gender" class="form-select @error('gender') is-invalid @enderror" name="gender" required>
              <option value="">Select Gender</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="other">Other</option>
            </select>
            @error('gender')
            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
          </div>

          <div class="sp-fld">
            <label for="phone_number">{{ __('Phone Number') }} <span class="opt">optional</span></label>
            <input id="phone_number" type="text" class="form-control @error('phone_number') is-invalid @enderror"
                   name="phone_number" value="{{ old('phone_number') }}">
            @error('phone_number')
            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
          </div>

          <div class="sp-fld">
            <label for="date_of_birth">{{ __('Date of Birth') }} <span class="opt">optional</span></label>
            <input id="date_of_birth" type="date" class="form-control @error('date_of_birth') is-invalid @enderror"
                   name="date_of_birth" value="{{ old('date_of_birth') }}">
            @error('date_of_birth')
            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
          </div>

          <div class="sp-fld full">
            <label for="address">{{ __('Address') }} <span class="opt">optional</span></label>
            <textarea id="address" class="form-control @error('address') is-invalid @enderror"
                      name="address">{{ old('address') }}</textarea>
            @error('address')
            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
          </div>
        </div>

        <div class="d-flex justify-content-end mt-3">
          <button type="submit" class="sp-button sp-go">{{ __('Register') }}</button>
        </div>
      </form>
    </x-sp.box>
  </div>
  </div>
@endsection
