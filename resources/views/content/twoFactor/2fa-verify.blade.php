@extends('layouts/contentNavbarLayout')

@section('title', 'Security Verification')

@section('content')
  <div class="sp-page sp-2fa">
    <x-sp.page-header eyebrow="Account security" title="Security verification required"
                      lede="Enter the verification code sent to you via {{ ucfirst($method) }}." />

    <section class="sp-box sp-2fa-narrow">
      <div class="sp-box-body sp-2fa-body">
        <form method="POST" action="{{ $method === 'email' ? route('two-factor.email.confirm') : route('2fa.verify-setup') }}" class="needs-validation sp-auth-form" novalidate>
          @csrf
          <input type="hidden" name="method" value="{{ $method }}">

          <div class="sp-fld verification-code-wrapper">
            <label for="code">Verification code <span class="req">*</span></label>
            <div class="sp-slots-wrap">
              <input type="text"
                     class="sp-ctl sp-code verification-input @error('code') is-bad @enderror"
                     id="code"
                     name="code"
                     maxlength="6"
                     autocomplete="off"
                     autocapitalize="characters"
                     spellcheck="false"
                     required
                     pattern="[0-9]{6}" inputmode="numeric"
                     placeholder="Enter 6-digit code"
                     aria-label="6 character verification code"
                     aria-required="true">
              <div class="character-slots" aria-hidden="true">
                @for($i = 0; $i < 6; $i++)
                  <span class="character-slot"></span>
                @endfor
              </div>
            </div>
            @error('code')
              <p class="sp-err">{{ $message }}</p>
            @enderror
            <p class="sp-hint">The code is case-sensitive. Enter it exactly as shown.</p>
          </div>

          <div class="sp-2fa-timer">
            <span>Code expires in <strong id="timer">05:00</strong></span>
            <button type="button" class="sp-button sp-quiet disabled" id="resendButton">
              <i class="bx bx-refresh"></i> Resend code
            </button>
          </div>

          <button type="submit" class="sp-button sp-go">
            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            Verify identity
          </button>
          <a href="{{ route('profile.index') }}" class="sp-button sp-quiet">Cancel</a>
        </form>

        <p class="sp-note"><i class="bx bx-shield-quarter" aria-hidden="true"></i>
          <span>This extra step helps keep your account secure.</span>
        </p>
      </div>
    </section>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const input = document.querySelector('.verification-input');
      const slots = document.querySelectorAll('.character-slot');

      input.addEventListener('input', function(e) {
        const value = e.target.value.toUpperCase();
        e.target.value = value;
        slots.forEach((slot, index) => {
          slot.classList.toggle('is-filled', Boolean(value[index]));
        });
      });

      let timeLeft = 300;
      const timerElement = document.querySelector('#timer');
      const resendButton = document.querySelector('#resendButton');

      const updateTimer = () => {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        timerElement.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        if (timeLeft === 0) {
          resendButton.classList.remove('disabled');
          resendButton.setAttribute('aria-disabled', 'false');
          clearInterval(timerInterval);
        } else {
          timeLeft--;
        }
      };

      const timerInterval = setInterval(updateTimer, 1000);
      updateTimer();

      const form = document.querySelector('form.needs-validation');
      form.addEventListener('submit', function(e) {
        const code = input.value.trim();
        if (!code || code.length !== 6) {
          e.preventDefault();
          return;
        }

        const spinner = form.querySelector('.spinner-border');
        const submitBtn = form.querySelector('button[type="submit"]');

        spinner.classList.remove('d-none');
        submitBtn.disabled = true;
        submitBtn.setAttribute('aria-busy', 'true');
      });
    });
  </script>
@endsection
