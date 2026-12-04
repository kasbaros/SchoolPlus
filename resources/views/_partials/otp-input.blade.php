{{--
  Six-box one-time code. One real input (so paste, SMS/email autofill and
  password managers work) sits invisibly over six display cells that
  public/assets/js/sp-otp.js keeps in sync. Without JS it is a plain field.
  @param string $name   field name posted to the server
  @param string $label  visible label
  @param string $id     optional element id (defaults to otp-{name})
--}}
@php
  $otpId = $id ?? 'otp-' . str_replace('_', '-', $name);
  $otpBad = $errors->has($name);
@endphp
<div class="sp-fld">
  <label for="{{ $otpId }}">{{ $label }}</label>
  <div class="sp-otp {{ $otpBad ? 'is-bad is-shake' : '' }}" data-otp>
    <input type="text" id="{{ $otpId }}" name="{{ $name }}"
           class="sp-ctl sp-code sp-otp-input {{ $otpBad ? 'is-bad' : '' }}"
           inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6"
           required autofocus spellcheck="false"
           title="Enter the six-digit code"
           @if($otpBad) aria-invalid="true" aria-describedby="{{ $otpId }}-err" @endif>
    <div class="sp-otp-cells" aria-hidden="true">
      <span class="sp-otp-cell"></span><span class="sp-otp-cell"></span><span class="sp-otp-cell"></span>
      <span class="sp-otp-sep"></span>
      <span class="sp-otp-cell"></span><span class="sp-otp-cell"></span><span class="sp-otp-cell"></span>
    </div>
  </div>
  @if($otpBad)
    <p class="sp-err" id="{{ $otpId }}-err">{{ $errors->first($name) }}</p>
  @endif
</div>
