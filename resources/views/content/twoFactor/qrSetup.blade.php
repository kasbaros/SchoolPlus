@extends('layouts/contentNavbarLayout')
@section('title', 'Set Up QR Code 2FA')

@section('content')
  <div class="sp-page sp-2fa">
    <x-sp.page-header eyebrow="Account security" title="Two-factor authentication setup"
                      lede="Link an authenticator app to your account." />

    @if(isset($setupData))
      <div class="sp-2fa-split">
        <section class="sp-box">
          <header><div><h2>1. Scan and verify</h2><p>Scan this QR code with your authenticator app.</p></div></header>
          <div class="sp-box-body sp-2fa-body">
            <div class="sp-qr qr-code-container">
              {!! $setupData['qr_code_svg'] !!}
            </div>

            <div class="sp-fld manual-code-section">
              <label for="manualCode">Can't scan the QR code?</label>
              <div class="sp-secret">
                <input type="text" class="sp-ctl" value="{{ $setupData['manual_code'] }}" id="manualCode" readonly>
                <button class="sp-button sp-quiet" type="button" id="copyManualCodeBtn" aria-label="Copy setup key">
                  <i class="bx bx-copy"></i>
                </button>
              </div>
              <p class="sp-hint">Enter this key manually in your authenticator app.</p>
            </div>

            <hr class="sp-auth-sep">

            <form id="verificationForm" action="{{ route('2fa.verify-setup') }}" method="POST" class="sp-auth-form verify-section">
              @csrf
              <div class="sp-fld">
                <label for="verificationDigit0">Enter the 6-digit code from your app <span class="req">*</span></label>
                <div class="sp-digits verification-input">
                  @for($i = 0; $i < 6; $i++)
                    <input type="text"
                           id="verificationDigit{{ $i }}"
                           name="verification_code[]"
                           class="sp-ctl sp-digit verification-digit @error('verification_code') is-bad @enderror"
                           maxlength="1"
                           pattern="[0-9]"
                           inputmode="numeric"
                           aria-label="Digit {{ $i + 1 }}"
                           required>
                  @endfor
                </div>
                <input type="hidden" name="verification_code" id="combinedCode">
                @error('verification_code')
                  <p class="sp-err">{{ $message }}</p>
                @enderror
              </div>

              <button type="submit" class="sp-button sp-go">Verify &amp; enable 2FA</button>
            </form>
          </div>
        </section>

        <div class="sp-2fa-stack">
          <section class="sp-box">
            <header><div><h2>Setup instructions</h2></div></header>
            <div class="sp-box-body">
              <ol class="sp-steps-list">
                <li><strong>Install an app.</strong> Use an authenticator app such as Google Authenticator or Authy.</li>
                <li><strong>Add the account.</strong> Scan the QR code or enter the setup key manually.</li>
                <li><strong>Confirm.</strong> Enter the code from your app to complete setup.</li>
              </ol>
            </div>
          </section>

          <section class="sp-box backup-codes-section">
            <header>
              <div><h2>Backup codes</h2><p>Each code can be used once.</p></div>
              <button class="sp-button sp-quiet" type="button" id="printBackupCodesBtn">
                <i class="bx bx-printer"></i> Print codes
              </button>
            </header>
            <div class="sp-box-body sp-2fa-body">
              <p class="sp-note"><i class="bx bx-shield-quarter" aria-hidden="true"></i>
                <span>Save these backup codes somewhere safe. You need them if you lose your phone.</span>
              </p>
              <ul class="sp-codes">
                @foreach ($setupData['backup_codes'] as $index => $backupCode)
                  <li>{{ $backupCode }}</li>
                @endforeach
              </ul>
            </div>
          </section>
        </div>
      </div>
    @else
      <section class="sp-box">
        <div class="sp-box-body sp-2fa-empty">
          <i class="bx bx-error-circle" aria-hidden="true"></i>
          <h2>Setup data not found</h2>
          <p>Please restart the setup process.</p>
          <a href="{{ route('profile.index') }}" class="sp-button sp-go">Return to profile</a>
        </div>
      </section>
    @endif
  </div>

  <!-- end content -->

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const verificationInputs = document.querySelectorAll('.verification-digit');
      verificationInputs.forEach((input, index) => {
        input.addEventListener('input', function(e) {
          if (this.value.length === this.maxLength) {
            if (index < verificationInputs.length - 1) {
              verificationInputs[index + 1].focus();
            }
          }
        });
        input.addEventListener('keydown', function(e) {
          if (e.key === 'Backspace' && !this.value && index > 0) {
            verificationInputs[index - 1].focus();
          }
        });
      });
    });

    function copyManualCode() {
      const manualCode = document.getElementById('manualCode');
      manualCode.select();
      document.execCommand('copy');
      const btn = manualCode.nextElementSibling;
      const originalText = btn.innerHTML;
      btn.innerHTML = '<i class="bx bx-check"></i>';
      setTimeout(() => {
        btn.innerHTML = originalText;
      }, 2000);
    }

    function printBackupCodes() {
      const printContent = document.querySelector('.backup-codes-section').cloneNode(true);
      const windowPrint = window.open('', '', 'width=900,height=600');
      windowPrint.document.write(`

      </head>
      <body>
        <h2>2FA Backup Codes</h2>
        <p class="alert">Store these codes in a secure location. Each code can only be used once.</p>
        ${printContent.innerHTML}

  `);
      windowPrint.document.close();
      windowPrint.focus();
      windowPrint.print();
      windowPrint.close();
    }

    document.addEventListener('DOMContentLoaded', function() {
      const copyBtn = document.getElementById('copyManualCodeBtn');
      if (copyBtn) copyBtn.addEventListener('click', copyManualCode);
      const printBtn = document.getElementById('printBackupCodesBtn');
      if (printBtn) printBtn.addEventListener('click', printBackupCodes);

      const form = document.getElementById('verificationForm');
      if (!form) return;
      const inputs = form.querySelectorAll('.verification-digit');
      const combinedInput = document.getElementById('combinedCode');

      inputs.forEach((input, index) => {
        input.addEventListener('input', function(e) {
          this.value = this.value.replace(/[^0-9]/g, '');

          if (this.value && index < inputs.length - 1) {
            inputs[index + 1].focus();
          }

          updateCombinedValue();
        });

        input.addEventListener('keydown', function(e) {
          if (e.key === 'Backspace' && !this.value && index > 0) {
            inputs[index - 1].focus();
            e.preventDefault();
          }
        });

        input.addEventListener('paste', function(e) {
          e.preventDefault();
          const pastedData = e.clipboardData.getData('text');
          const numbers = pastedData.replace(/[^0-9]/g, '').split('');

          numbers.forEach((number, i) => {
            if (i < inputs.length) {
              inputs[i].value = number;
            }
          });

          updateCombinedValue();

          if (numbers.length > 0) {
            const nextInput = inputs[Math.min(index + numbers.length, inputs.length - 1)];
            nextInput.focus();
          }
        });
      });

      function updateCombinedValue() {
        const combined = Array.from(inputs).map(input => input.value).join('');
        combinedInput.value = combined;
      }

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        updateCombinedValue();

        if (combinedInput.value.length === 6) {
          this.submit();
        }
      });
    });
  </script>
@endsection
