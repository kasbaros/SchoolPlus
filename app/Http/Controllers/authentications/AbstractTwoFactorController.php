<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorAuthentication;
use App\Models\User;
use App\Services\twoFactor\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;




abstract class AbstractTwoFactorController extends Controller
{
  protected TwoFactorService $twoFactorService;



  public function __construct(TwoFactorService $twoFactorService)
  {
    $this->twoFactorService = $twoFactorService;
  }



  public function showVerificationForm(): View
  {
    return view('content.twoFactor.2fa-verify', [
      'method' => $this->getMethod()
    ]);
  }



  abstract protected function getMethod(): string;



  protected function redirectIfEnabled(User $user, string $method): ?RedirectResponse
  {
    if ($this->isMethodEnabled($user, $method)) {
      Log::warning('Attempted to access 2FA setup while already enabled', [
        'user_id' => $user->id,
        'method' => $method
      ]);
      return redirect()
        ->route('profile.index')
        ->with('warning', "{$method} Two-Factor Authentication is already enabled.");
    }
    return null;
  }



  protected function isMethodEnabled(User $user, string $method): bool
  {
    $twoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', $method)
      ->first();

    return $twoFactorAuth && $twoFactorAuth->is_enabled &&
      ($twoFactorAuth->settings['setup_complete'] ?? false);
  }
}
