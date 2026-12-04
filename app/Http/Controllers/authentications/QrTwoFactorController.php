<?php


namespace App\Http\Controllers\authentications;

use App\Models\TwoFactorAuthentication;
use App\Models\User;
use App\Services\twoFactor\TwoFactorService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use PragmaRX\Google2FA\Exceptions\InvalidCharactersException;
use PragmaRX\Google2FA\Google2FA;

class QrTwoFactorController extends AbstractTwoFactorController
{
  protected Google2FA $google2fa;

  public function __construct(TwoFactorService $twoFactorService, Google2FA $google2fa)
  {
    parent::__construct($twoFactorService);
    $this->google2fa = $google2fa;
  }

  public function setup(Request $request): View|RedirectResponse
  {
    Log::info('QR Setup request received.');

    $user = $request->user();
    $method = $this->getMethod();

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

    try {
      if (empty($twoFactorAuth->settings['qr_code'])) {
        $result = $this->setupNewQrCode($user, $twoFactorAuth);
        $setupData = $result['setupData'];
      } else {
        $setupData = $this->getExistingQrSetup($user, $twoFactorAuth);
      }

      return view('content.twoFactor.qrSetup', [
        'setupData' => $setupData
      ]);
    } catch (Exception $e) {
      Log::error('QR setup failed', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()
        ->route('profile.index')
        ->with('error', 'Failed to generate QR setup data.');
    }
  }

  protected function getMethod(): string
  {
    return 'qr';
  }

  private function setupNewQrCode(User $user, TwoFactorAuthentication $twoFactorAuth): array
  {
    $result = $this->twoFactorService->enable($user, $this->getMethod());

    if (!$result['status']) {
      throw new Exception($result['message']);
    }

    $setupData = $result['setupData'];
    $qrCodeUrl = $this->google2fa->getQRCodeUrl(
      config('app.name'),
      $user->email,
      $setupData['manual_code']
    );

    $svg = $this->generateQrCodeSvg($qrCodeUrl);

    $twoFactorAuth->settings = [
      'temp_code' => $setupData['manual_code'],
      'secret' => $setupData['manual_code'],
      'qr_code' => $svg,
      'setup_complete' => false
    ];
    $twoFactorAuth->save();

    return $result;
  }

  private function generateQrCodeSvg(string $qrCodeUrl): string
  {
    $renderer = new ImageRenderer(
      new RendererStyle(200),
      new SvgImageBackEnd()
    );
    $writer = new Writer($renderer);
    return $writer->writeString($qrCodeUrl);
  }

  private function getExistingQrSetup(User $user, TwoFactorAuthentication $twoFactorAuth): array
  {
    return [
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

  public function verify(Request $request): RedirectResponse
  {
    $request->validate([
      'verification_code' => ['required', 'string', 'size:6'],
    ]);

    $user = $request->user();
    $twoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', $this->getMethod())
      ->first();

    if (!$twoFactorAuth) {
      return redirect()->back()->with('error', '2FA setup not found.');
    }

    $code = is_array($request->verification_code)
      ? implode('', $request->verification_code)
      : $request->verification_code;

    try {
      $valid = $this->google2fa->verifyKey(
        str_replace(' ', '', $twoFactorAuth->settings['secret']),
        $code
      );

      if ($valid) {
        $this->completeSetup($twoFactorAuth);
        return redirect()
          ->route('profile.index')
          ->with('success', 'Two-Factor Authentication setup verified and enabled.');
      }

      return redirect()
        ->back()
        ->with('error', 'Invalid verification code. Please try again.');
    } catch (InvalidCharactersException $e) {
      Log::error('Invalid secret key format', [
        'user_id' => $user->id,
        'error' => $e->getMessage()
      ]);
      return redirect()
        ->back()
        ->with('error', 'Invalid secret key format. Please contact support.');
    }
  }

  private function completeSetup(TwoFactorAuthentication $twoFactorAuth): void
  {
    $settings = $twoFactorAuth->settings;
    $settings['setup_complete'] = true;
    $twoFactorAuth->settings = $settings;
    $twoFactorAuth->is_enabled = true;
    $twoFactorAuth->save();

    Log::info('2FA setup completed', ['id' => $twoFactorAuth->id]);
  }

  public function authenticate(Request $request): RedirectResponse
  {
    $request->validate([
      '2fa_code' => ['required', 'string', 'size:6'],
      'remember_device' => ['sometimes', 'boolean']
    ]);

    $user = $request->user();
    $twoFactorAuth = TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', $this->getMethod())
      ->where('is_enabled', true)
      ->first();

    if (!$twoFactorAuth) {
      Log::error('2FA authentication failed: No enabled 2FA setup found', [
        'user_id' => $user->id,
        'method' => $this->getMethod()
      ]);
      return redirect()
        ->route('auth-login-basic')
        ->with('error', 'Two-Factor Authentication is not properly set up.');
    }

    $code = is_array($request->input('2fa_code'))
      ? implode('', $request->input('2fa_code'))
      : $request->input('2fa_code');

    try {
      $valid = $this->google2fa->verifyKey(
        str_replace(' ', '', $twoFactorAuth->settings['secret']),
        $code
      );

      if ($valid) {
        session(['2fa_passed' => true]);

        // "Remember this device" is not stored: the users table has no
        // two_factor_remember_* columns (adding them needs a migration).

        Log::info('2FA authentication successful', [
          'user_id' => $user->id,
          'method' => $this->getMethod(),
          'remember_device' => $request->boolean('remember_device')
        ]);

        \App\Services\audit\AuditTrail::record('auth', '2fa-passed', 'passed two-step verification', $user, ['method' => $this->getMethod()] + \App\Services\audit\AuditTrail::requestContext(), $user);

        return redirect()->intended(route('school-partials'));
      }

      \App\Services\audit\AuditTrail::record('auth', '2fa-failed', 'entered a wrong two-step code', $user, ['method' => $this->getMethod()] + \App\Services\audit\AuditTrail::requestContext(), $user);

      Log::warning('2FA authentication failed: Invalid code', [
        'user_id' => $user->id,
        'method' => $this->getMethod()
      ]);

      return redirect()
        ->back()
        ->with('error', 'Invalid authentication code. Please try again.');

    } catch (InvalidCharactersException $e) {
      Log::error('2FA authentication failed: Invalid secret format', [
        'user_id' => $user->id,
        'error' => $e->getMessage()
      ]);

      return redirect()
        ->back()
        ->with('error', 'Authentication failed. Please contact support.');
    }
  }

}
