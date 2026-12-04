{{-- Footer for the 2FA screens: switch method (when the account has more than one) and sign out. --}}
@php $twoFaMethods = (array) session('2fa_methods', []); @endphp
<div class="sp-auth-foot">
  @if(($showSwitch ?? true) && count($twoFaMethods) > 1)
    <a href="{{ route('2fa.select') }}"><i class="bx bx-transfer-alt" aria-hidden="true"></i> Use another method</a>
    <span class="sp-auth-dot" aria-hidden="true">&middot;</span>
  @endif
  <form method="POST" action="{{ route('logout') }}" class="d-inline">
    @csrf
    <button type="submit" class="sp-linkbtn"><i class="bx bx-log-out" aria-hidden="true"></i> Sign out</button>
  </form>
</div>
