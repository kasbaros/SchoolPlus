<?php

namespace App\Services\twoFactor;

use App\Models\TwoFactorAuthentication;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PragmaRX\Google2FALaravel\Google2FA;

class QrTwoFactor extends TwoFactorMethod
{
  private mixed $google2fa;
  private string $rateLimiterKey;

  public function __construct(Request $request, User $user, TwoFactorAuthentication $twoFactorAuth)
  {
    parent::__construct($request, $user, $twoFactorAuth);
    $this->google2fa = app(Google2FA::class);
    $this->rateLimiterKey = 'login:' . $this->user->id;

    Log::info('QrTwoFactor initialized for user', ['user_id' => $this->user->id]);
  }

  public function generate(): string
  {
    if (empty($this->user->email)) {
      Log::error('User email is required for QR code generation', ['user_id' => $this->user->id]);
      throw new InvalidArgumentException('User email is required for QR code generation');
    }

    Log::info('Generating QR code for user', ['user_id' => $this->user->id]);

    $this->cleanupOldSecrets();

    $secret = $this->generateAndStoreSecret();

    Log::info('Generated secret', ['user_id' => $this->user->id]);

    $qrCodeUrl = $this->generateQrCodeUrl($secret);

    Log::info('Generated QR code URL', ['user_id' => $this->user->id]);

    return $qrCodeUrl;
  }

  private function cleanupOldSecrets(): void
  {
  }

  private function generateAndStoreSecret(): string
  {
    $secret = $this->google2fa->generateSecretKey();

    Log::info('Generated new secret key', ['user_id' => $this->user->id]);

    $this->twoFactorAuth->settings = array_merge(
      $this->twoFactorAuth->settings ?? [],
      [
        'secret' => $secret,
        'created_at' => now()->timestamp,
        'last_used_at' => null,
        'setup_token_expiry' => now()->addMinutes(
          config('two_factor.setup_token_expiry', 15)
        )->timestamp,
      ]
    );

    $this->twoFactorAuth->save();

    Log::info('Saved 2FA settings', [
      'user_id' => $this->user->id,
      'has_secret' => !empty($secret)
    ]);

    return $secret;
  }

  private function generateQrCodeUrl(string $secret): string
  {
    try {
      $qrCodeUrl = $this->google2fa->getQRCodeUrl(
        config('app.name'),
        $this->user->email,
        $secret
      );

      Log::info('Generated QR code URL successfully', [
        'user_id' => $this->user->id,
        'url_length' => strlen($qrCodeUrl)
      ]);

      return $qrCodeUrl;
    } catch (Exception $e) {
      Log::error('Failed to generate QR code URL', [
        'user_id' => $this->user->id,
        'error' => $e->getMessage()
      ]);
      throw $e;
    }
  }

  public function getTwoFactorAuth(): TwoFactorAuthentication
  {
    return $this->user->twoFactorAuth()->firstOrCreate([
      'method' => 'qr'
    ]);
  }

  public function send($code): bool
  {
    return true;
  }

  public function validate($code): bool
  {
    $this->applyRateLimit();

    $settings = $this->twoFactorAuth->settings;
    if (empty($settings['secret'])) {
      throw new InvalidArgumentException('No 2FA secret found');
    }

    $isValid = $this->google2fa->verifyKey($settings['secret'], $code, config('two_factor.window', 1));

    if ($isValid) {
      $this->updateLastUsedTimestamp();
      $this->clearRateLimit();
      Cache::increment('2fa:usage:' . $this->user->id);
    } else {
      $this->incrementRateLimit();
      $this->trackMetric('failed_attempts', 1);
      Log::warning('Invalid 2FA code', ['user_id' => $this->user->id]);
    }

    return $isValid;
  }

  private function applyRateLimit(): void
  {
    if (RateLimiter::tooManyAttempts($this->rateLimiterKey, 5)) {
      $this->trackMetric('failed_attempts', 1);
      throw new InvalidArgumentException('Too many attempts. Try again later.');
    }
  }

  private function trackMetric(string $metric, int $value): void
  {
    Log::info("Metric tracked: $metric", ['value' => $value]);
    // Http::post('http://metrics.service/track', ['metric' => $metric, 'value' => $value]);
  }

  private function updateLastUsedTimestamp(): void
  {
    $settings = $this->twoFactorAuth->settings;
    $settings['last_used_at'] = now()->timestamp;
    $this->twoFactorAuth->settings = $settings;
    $this->twoFactorAuth->save();
  }

  private function clearRateLimit(): void
  {
    RateLimiter::clear($this->rateLimiterKey);
  }

  private function incrementRateLimit(): void
  {
    RateLimiter::hit($this->rateLimiterKey);
  }



  public function getSetupData(): array
  {
    Log::info('Fetching setup data', ['user_id' => $this->user->id]);

    $settings = $this->twoFactorAuth->settings;
    if (empty($settings['secret'])) {
      Log::info('No secret found, generating new secret', ['user_id' => $this->user->id]);
      $secret = $this->generateAndStoreSecret();
    } else {
      $secret = $settings['secret'];
    }

    $qrCodeUrl = $this->generateQrCodeUrl($secret);

    $manualCode = trim(chunk_split($secret, 4, ' '));
    $this->trackMetric('setup_completion_rate', 1);

    return [
      'type' => 'qr',
      'requires_verification' => true,
      'qr_code_url' => $qrCodeUrl,
      'manual_code' => $manualCode,
      'additional_fields' => [],
      'setup_instructions' => [
        'Download a 2FA app like Google Authenticator',
        'Scan the QR code with your app',
        'Enter the code shown in your app to verify'
      ],
      'backup_codes' => $this->generateBackupCodes()
    ];
  }

  public function generateBackupCodes(int $count = 8): array
  {
    $backupCodes = [];
    for ($i = 0; $i < $count; $i++) {
      $backupCodes[] = Str::random(10);
    }
    $this->twoFactorAuth->backup_codes = $backupCodes;
    $this->twoFactorAuth->save();

    return $backupCodes;
  }

  public function revoke(): bool
  {
    $this->twoFactorAuth->settings = [];
    return $this->twoFactorAuth->save();
  }

  public function rotateSecret(): void
  {
    $secret = $this->generateAndStoreSecret();
    $this->notifySecretRotation($secret);
  }

  private function notifySecretRotation(string $secret): void
  {
    Log::info('Secret rotated', ['user_id' => $this->user->id]);
  }
}
