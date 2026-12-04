<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorAuthentication;
use App\Models\User;
use App\Services\twoFactor\EmailTwoFactor;
use App\Services\twoFactor\TwoFactorService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use PragmaRX\Google2FA\Exceptions\InvalidCharactersException;
use PragmaRX\Google2FA\Google2FA;


class TwoFactorController extends Controller
{
  protected TwoFactorService $twoFactorService;
  protected Google2FA $google2fa;

  public function __construct(Google2FA $google2fa, TwoFactorService $twoFactorService)
  {
    $this->google2fa = $google2fa;
    $this->twoFactorService = $twoFactorService;
  }


  public function setup(Request $request, ?string $method = null): RedirectResponse
  {
    $user = $request->user();
    $method = $method ?? $request->input('method');
    if (!$method) {
      $request->session()->flash('error', 'Please select a 2FA method.');
      return redirect()->back();
    }
    if ($redirect = $this->redirectIfEnabled($user, $method)) {
      return $redirect;
    }
    $methodResponse = $this->twoFactorService->getMethod($method, $user);
    if (!$methodResponse['status']) {
      $request->session()->flash('warning', $methodResponse['message']);
      return redirect()->back();
    }
    try {
      $methodInstance = $methodResponse['methodInstance'];
      $qrCodeUrl = $methodInstance->generate();
      $methodInstance->send($qrCodeUrl);
      $setupData = $methodInstance->getSetupData();
      if ($method === 'qr') {
        $setupData['qr_code_url'] = $qrCodeUrl;
      }
      TwoFactorAuthentication::updateOrCreate(
        ['user_id' => $user->id, 'method' => $method],
        [
          'is_enabled' => false,
          'settings' => $setupData,
          'backup_codes' => [],
        ]
      );
      Log::info('2FA setup started', [
        'user_id' => $user->id,
        'method' => $method,
        'hasQR' => isset($setupData['qr_code_url']),
      ]);
      if ($method === 'email') {
        return redirect()->route('two-factor.verify.form', ['method' => 'email'])
          ->with('success', 'We emailed you a 6-digit code. Enter it to turn on email 2FA.');
      }
      return redirect()->route('two-factor.qrSetup');
    } catch (Exception $e) {
      Log::error("2FA setup failed: {$e->getMessage()}", [
        'user_id' => $user->id,
        'trace' => $e->getTraceAsString()
      ]);
      $request->session()->flash('error', "Failed to set up {$method} 2FA.");
      return redirect()->back();
    }
  }



  private function redirectIfEnabled(User $user, string $method): ?RedirectResponse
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



  private function isMethodEnabled(User $user, string $method): bool
  {
    $twoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', $method)
      ->first();

    return $twoFactorAuth && $twoFactorAuth->is_enabled &&
      ($twoFactorAuth->settings['setup_complete'] ?? false);
  }

  public function qrSetup(Request $request): View|Factory|RedirectResponse
  {
    Log::info('QR Setup request received.');

    $user = $request->user();
    $method = 'qr';

    if ($redirect = $this->redirectIfEnabled($user, $method)) {
      return $redirect;
    }

    Log::info('Fetching or creating TwoFactorAuthentication entry for user', [
      'user_id' => $user->id,
      'method' => $method,
    ]);

    $twoFactorAuth = TwoFactorAuthentication::firstOrCreate(
      ['user_id' => $user->id, 'method' => $method],
      [
        'is_enabled' => false,
        'settings' => [],
        'backup_codes' => [],
        'created_at' => now()
      ]
    );

    $setupData = null;
    if (empty($twoFactorAuth->settings['qr_code'])) {
      Log::info('QR Code URL not found in existing database entry, generating new QR setup data.');

      try {
        $result = $this->twoFactorService->enable($user, $method, [
          'recovery_email' => $request->input('recovery_email')
        ]);

        if (!$result['status']) {
          Log::error('Failed to generate QR setup data.', ['error' => $result['message']]);
          return redirect()->route('profile.index')->with('error', 'Failed to generate QR setup data.');
        }

        $setupData = $result['setupData'];

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
          config('app.name'),
          $user->email,
          $setupData['manual_code']
        );

        $renderer = new ImageRenderer(
          new RendererStyle(200),
          new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($qrCodeUrl);

        $twoFactorAuth->settings = array_merge($twoFactorAuth->settings, [
          'temp_code' => $setupData['manual_code'],
          'secret' => $setupData['manual_code'],
          'qr_code' => $svg,
          'setup_complete' => false,
        ]);
        $twoFactorAuth->save();

        $setupData = [
          'qr_code_svg' => $svg,
          'qr_code_url' => $qrCodeUrl,
          'manual_code' => $setupData['manual_code'],
          'backup_codes' => $twoFactorAuth->backup_codes
        ];

        Log::info('Updated TwoFactorAuthentication entry with new setup data.', [
          'id' => $twoFactorAuth->id,
          'user_id' => $user->id,
          'method' => $method,
        ]);

      } catch (Exception $e) {
        Log::error('Exception occurred while generating QR setup data.', [
          'user_id' => $user->id,
          'method' => $method,
          'error' => $e->getMessage(),
          'trace' => $e->getTraceAsString()
        ]);
        return redirect()->route('profile.index')->with('error', 'Failed to generate QR setup data.');
      }
    } else {
      $setupData = [
        'qr_code_svg' => $twoFactorAuth->settings['qr_code'],
        'qr_code_url' => $this->google2fa->getQRCodeUrl(
          config('app.name'),
          $user->email,
          $twoFactorAuth->settings['secret']
        ),
        'manual_code' => $twoFactorAuth->settings['secret'],
        'backup_codes' => $twoFactorAuth->backup_codes
      ];
    }

    Log::info('Rendering QR setup view', ['user_id' => $user->id]);

    return view('content.twoFactor.qrSetup', [
      'setupData' => $setupData
    ]);
  }

  public function enable(Request $request, string $method): RedirectResponse
  {

    $user = auth()->user();

    if ($redirect = $this->redirectIfEnabled($user, $method)) {
      return $redirect;
    }

    $twoFactorAuth = $this->twoFactorService->enable(
      $user,
      $method,
      ['recovery_email' => $request->input('recovery_email')]
    );


    if ($method === 'email') {
      $methodResponse = $this->twoFactorService->getMethod('email', auth()->user());
      if (!$methodResponse['status']) {
        session()->flash('error', $methodResponse['message']);
        return redirect()->back();
      }
      $methodInstance = $methodResponse['methodInstance'];
      $code = $methodInstance->generate();
      $methodInstance->send($code);
      return redirect()->route('two-factor.verify.form', ['method' => $method]);
    }

    return redirect()->route('two-factor.setup', $method)->with('success', '2FA has been enabled successfully.');
  }

  /** Login: the user has more than one method switched on and picks one. */
  public function select(Request $request): View|RedirectResponse
  {
    if ($request->session()->get('2fa_passed') === true) {
      return redirect()->intended('partials/school-partials');
    }

    $methods = $this->enabledMethods($request->user());

    if (!$methods) {
      return redirect()->route('auth-login-basic');
    }
    if (count($methods) === 1) {
      $request->session()->put('2fa_method', $methods[0]);
      return redirect()->route($methods[0] === 'email' ? '2fa.email' : '2fa.show');
    }

    return view('content.authentications.auth-select-2fa-option', [
      'methods' => $methods,
      'current' => $request->session()->get('2fa_method'),
      'maskedEmail' => $this->maskEmail($request->user()->email),
    ]);
  }

  /** POST from the chooser. Email is only sent once it is picked. */
  public function choose(Request $request): RedirectResponse
  {
    if ($request->session()->get('2fa_passed') === true) {
      return redirect()->intended('partials/school-partials');
    }

    $data = $request->validate(['method' => 'required|in:qr,email']);
    $user = $request->user();

    $row = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', true)
      ->where('method', $data['method'])
      ->first();

    if (!$row) {
      return redirect()->route('2fa.select')->with('error', 'That method is not set up for your account.');
    }

    $request->session()->put('2fa_method', $row->method);

    if ($row->method !== 'email') {
      return redirect()->route('2fa.show');
    }

    // Switching back and forth should not fire a new email every time.
    $sentAt = (int) $request->session()->get('2fa_email_sent_at', 0);
    if ($sentAt && now()->timestamp - $sentAt < 60) {
      return redirect()->route('2fa.email');
    }

    $sent = EmailTwoFactor::sendLoginCode($request, $user, $row);

    return redirect()->route('2fa.email')->with(
      $sent ? 'success' : 'error',
      $sent ? 'We emailed you a 6-digit code.' : 'We could not send the code. Use Resend to try again.'
    );
  }

  public function email_challenge(Request $request): View
  {
    return view('content.authentications.auth-email-2fa-challenge', [
      'maskedEmail' => $this->maskEmail($request->user()?->email),
      'sentAt' => (int) $request->session()->get('2fa_email_sent_at', 0),
    ]);
  }

  /** @return string[] enabled methods, QR first */
  private function enabledMethods(?User $user): array
  {
    if (!$user) {
      return [];
    }

    return TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', true)
      ->orderByRaw("method = 'qr' desc")
      ->pluck('method')
      ->unique()
      ->values()
      ->all();
  }

  /** jane.doe@example.com -> ja•••••@example.com */
  private function maskEmail(?string $email): ?string
  {
    if (!$email || !str_contains($email, '@')) {
      return null;
    }
    [$local, $domain] = explode('@', $email, 2);
    $keep = mb_substr($local, 0, min(2, max(1, mb_strlen($local) - 1)));

    return $keep . str_repeat('•', max(3, mb_strlen($local) - mb_strlen($keep))) . '@' . $domain;
  }


  public function show(): Factory|\Illuminate\Foundation\Application|View|Application
  {
    return view('content.authentications.auth-2fa-challenge');
  }

  public function showConfirmation(Request $request): View|Factory|RedirectResponse|Application
  {
    $user = $request->user();
    try {
      $twoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
        ->orderBy('created_at', 'desc')
        ->firstOrFail();
      $method = $twoFactorAuth->method;
    } catch (ModelNotFoundException $e) {
      return redirect()->route('profile.index')->with('error', 'No 2FA setup data found. Please try again.');
    }
    if ($redirect = $this->redirectIfEnabled($user, $method)) {
      return $redirect;
    }
    return view('content.twoFactor.confirm', [
      'setupData' => [
        'qr_code_url' => $twoFactorAuth->settings['qr_code'] ?? '',
        'manual_code' => $twoFactorAuth->settings['secret'] ?? ''
      ],
      'method' => $method
    ]);
  }


  /**
   * Login challenge (email). Accepts the field "code" (or the older "2fa_code").
   */
  public function verify(Request $request): RedirectResponse
  {
    if (!$request->filled('code') && $request->filled('2fa_code')) {
      $request->merge(['code' => $request->input('2fa_code')]);
    }
    $request->validate([
      'code' => ['required', 'string', 'size:6'],
    ]);

    $user = Auth::user();
    if (!$user) {
      return redirect()->route('auth-login-basic')->withErrors('Your session has expired, please log in again.');
    }

    $twoFactor = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', 'email')
      ->where('is_enabled', true)
      ->first();

    if (!$twoFactor || !(new EmailTwoFactor($request, $user, $twoFactor))->validate($request->input('code'))) {
      \App\Services\audit\AuditTrail::record('auth', '2fa-failed', 'entered a wrong two-step code', $user, ['method' => 'email'] + \App\Services\audit\AuditTrail::requestContext(), $user);
      return redirect()->back()->withErrors([
        'code' => 'The provided 2FA code is incorrect or expired.',
      ])->withInput();
    }

    // "Remember this device" is not stored: it would need new columns (migration).
    $request->session()->put('2fa_passed', true);
    \App\Services\audit\AuditTrail::record('auth', '2fa-passed', 'passed two-step verification', $user, ['method' => 'email'] + \App\Services\audit\AuditTrail::requestContext(), $user);

    return redirect()->intended(route('school-partials'))->with('status', '2FA verified. Welcome back!');
  }

  public function showNotice(): Factory|View|Application
  {
    return view('content.twoFactor.2fa-notice');
  }

  public function showVerificationForm($method): Factory|View|Application
  {
    return view('content.twoFactor.2fa-verify', ['method' => $method]);
  }


  public function verifySetup(Request $request): RedirectResponse
  {
    $user = $request->user();

    $twoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', false)
      ->when($request->filled('method'), fn($q) => $q->where('method', $request->input('method')))
      ->latest('updated_at')
      ->first();

    if (!$twoFactorAuth) {
      return redirect()->route('profile.index')
        ->with('error', 'No 2FA setup method found. Please try again.');
    }

    $method = $twoFactorAuth->method;

    $enabledTwoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', true)
      ->where('method', $method)
      ->first();

    if ($enabledTwoFactorAuth) {
      try {
        $this->cleanupIncompleteSetup($twoFactorAuth);
      } catch (Exception $e) {
        Log::error('Failed to cleanup duplicate 2FA setup', [
          'user_id' => $user->id,
          'error' => $e->getMessage()
        ]);
      }

      return redirect()->route('profile.index')
        ->with('warning', 'Two-Factor Authentication is already enabled.');
    }

    $code = $request->input('verification_code', $request->input('code'));

    if (is_array($code)) {
      $code = implode('', $code);
    }

    try {
      DB::beginTransaction();

      $verified = match ($method) {
        'qr' => $this->verifyQrCode($twoFactorAuth, $code, $user),
        'email' => $this->verifyEmailCode($twoFactorAuth, $code, $user),
        default => throw new InvalidArgumentException("Unsupported 2FA method: {$method}")
      };

      if ($verified === true) {
        $settings = $twoFactorAuth->settings ?? [];
        $settings['setup_complete'] = true;
        $twoFactorAuth->update([
          'settings' => $settings,
          'is_enabled' => true,
          'enabled_at' => now()
        ]);
        Log::info('2FA setup verified and enabled', ['user_id' => $user->id, 'method' => $method]);

        DB::commit();

        return redirect()->route('profile.index')
          ->with('success', 'Two-Factor Authentication has been successfully enabled.');
      }

      DB::rollBack();

      // Keep the pending setup so the user can retry with the right code.
      Log::warning('Invalid 2FA setup code entered', ['user_id' => $user->id, 'method' => $method]);

      return redirect()->back()
        ->with('error', 'Invalid verification code. Please try again.');

    } catch (Exception $e) {
      DB::rollBack();

      try {
        $this->cleanupIncompleteSetup($twoFactorAuth);
      } catch (Exception $cleanupError) {
        Log::error('Failed to cleanup after 2FA verification error', [
          'user_id' => $user->id,
          'cleanup_error' => $cleanupError->getMessage()
        ]);
      }

      Log::error('2FA verification failed', [
        'user_id' => $user->id,
        'method' => $method,
        'error' => $e->getMessage()
      ]);

      return redirect()->route('profile.index')
        ->with('error', 'An error occurred during verification. Please try again.');
    }
  }



  private function cleanupIncompleteSetup(TwoFactorAuthentication $twoFactorAuth): void
  {
    try {
      DB::beginTransaction();

      Log::info('Cleaning up incomplete 2FA setup', [
        'user_id' => $twoFactorAuth->user_id,
        'method' => $twoFactorAuth->method
      ]);

      $twoFactorAuth->update([
        'settings' => null,
        'backup_codes' => null,
        'recovery_email' => null,
        'trusted_devices_enabled' => false,
        'enabled_at' => null
      ]);

      $twoFactorAuth->delete();

      DB::commit();
    } catch (Exception $e) {
      DB::rollBack();

      Log::error('Failed to cleanup incomplete 2FA setup', [
        'user_id' => $twoFactorAuth->user_id,
        'method' => $twoFactorAuth->method,
        'error' => $e->getMessage()
      ]);

      throw $e;
    }
  }

  /** True only when the TOTP code matches the pending secret. No side effects. */
  private function verifyQrCode(TwoFactorAuthentication $twoFactorAuth, ?string $code, User $user): bool
  {
    $secret = $twoFactorAuth->settings['secret'] ?? null;
    if (!$secret || !$code || !preg_match('/^\d{6}$/', trim($code))) {
      return false;
    }

    try {
      return (bool) $this->google2fa->verifyKey(str_replace(' ', '', $secret), trim($code));
    } catch (InvalidCharactersException $e) {
      Log::error('Invalid characters in the 2FA secret.', ['user_id' => $user->id]);
      return false;
    }
  }

  /** True only when the emailed setup code matches. No side effects beyond using up the code. */
  private function verifyEmailCode(TwoFactorAuthentication $twoFactorAuth, ?string $code, User $user): bool
  {
    if (!$code) {
      return false;
    }

    return (new EmailTwoFactor(request(), $user, $twoFactorAuth))->validate($code);
  }
}
