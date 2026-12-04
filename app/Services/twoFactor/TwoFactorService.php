<?php

namespace App\Services\twoFactor;

use App\Models\TwoFactorAuthentication;
use App\Models\User;
use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use ParagonIE\ConstantTime\Base32;

class TwoFactorService
{
  protected array $methodMap = [
    'email' => EmailTwoFactor::class,
    'qr' => QrTwoFactor::class,
  ];

  protected Request $request;

  public function __construct(Request $request)
  {
    $this->request = $request;
  }

  public function verify(User $user, string $method, string $code): array
  {
    $methodResponse = $this->getMethod($method, $user, 'verify');

    if (!$methodResponse['status']) {
      return $methodResponse;
    }

    $methodInstance = $methodResponse['methodInstance'];

    if (!$methodInstance->validate($code)) {
      return $this->errorResponse('Invalid 2FA code. Please try again.');
    }

    $this->enableTwoFactorAuthentication($methodInstance);

    if (method_exists($methodInstance, 'generateBackupCodes')) {
      $methodInstance->generateBackupCodes();
    }

    return $this->successResponse('2FA has been successfully enabled.');
  }

  public function getMethod(string $method, User $user, string $action = 'setup'): array
  {
    if (!isset($this->methodMap[$method])) {
      return $this->errorResponse("Invalid 2FA method: {$method}");
    }

    $twoFactorAuth = TwoFactorAuthentication::where([
      'user_id' => $user->id,
      'method' => $method,
    ])->first();

    $actionResponse = $this->handleAction($twoFactorAuth, $action, $method);
    if ($actionResponse['status'] && !$twoFactorAuth && $action === 'setup') {
      $twoFactorAuth = $this->createTwoFactorAuthentication($user, $method);
    }
    if (!$actionResponse['status']) {
      return $actionResponse;
    }

    $className = $this->methodMap[$method];
    return $this->successResponse('', [
      'methodInstance' => new $className($this->request, $user, $twoFactorAuth)
    ]);
  }

  private function errorResponse(string $message): array
  {
    return ['status' => false, 'message' => $message];
  }

  private function handleAction($twoFactorAuth, string $action, string $method): array
  {
    switch ($action) {
      case 'setup':
        return $this->handleSetupAction($twoFactorAuth, $method);
      case 'update':
        return $this->handleUpdateAction($twoFactorAuth, $method);
      case 'verify':
        return $this->handleVerifyAction($twoFactorAuth);
      default:
        return $this->errorResponse("Invalid action: {$action}");
    }
  }

  private function handleSetupAction($twoFactorAuth, string $method): array
  {
    if ($twoFactorAuth && $twoFactorAuth->is_enabled) {
      return $this->errorResponse('2FA is already enabled for this method');
    }

    // A missing row is created by getMethod(), which has the user.
    return $this->successResponse();
  }

  private function successResponse(string $message = '', array $data = []): array
  {
    return array_merge(['status' => true, 'message' => $message], $data);
  }


  private function handleUpdateAction($twoFactorAuth, string $method): array
  {
    if (!$twoFactorAuth || !$twoFactorAuth->is_enabled) {
      return $this->errorResponse('2FA must be enabled first before updating');
    }

    return $this->successResponse();
  }

  private function handleVerifyAction($twoFactorAuth): array
  {
    if (!$twoFactorAuth) {
      return $this->errorResponse('2FA setup not initiated');
    }

    return $this->successResponse();
  }

  private function enableTwoFactorAuthentication($methodInstance)
  {
    $twoFactorAuth = $methodInstance->getTwoFactorAuth();
    $twoFactorAuth->is_enabled = true;
    $twoFactorAuth->settings = array_filter($twoFactorAuth->settings, fn($key) => $key !== 'temp_code', ARRAY_FILTER_USE_KEY);
    $twoFactorAuth->enabled_at = now();
    $twoFactorAuth->save();
  }

  public function generateSecretKey(int $length = 32): string
  {
    return Base32::encodeUpper(random_bytes($length));
  }

  public function disable(User $user, string $method)
  {
    return TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', $method)
      ->update(['is_enabled' => false]);
  }

  public function getLoginCount(User $user)
  {
    return $user->login_count;
  }

  public function isTwoFactorEnabled(User $user): bool
  {
    return TwoFactorAuthentication::where('user_id', $user->id)
      ->where('is_enabled', true)
      ->exists();
  }

  public function verifyCode(string $code, User $user, string $method): array
  {
    Log::info('Verifying 2FA code', ['user_id' => $user->id, 'method' => $method]);

    $methodResponse = $this->getMethod($method, $user);

    if (!$methodResponse['status']) {
      return $this->logAndReturnError('GetMethod failed', $methodResponse['message']);
    }

    $methodInstance = $methodResponse['methodInstance'];

    if ($methodInstance && method_exists($methodInstance, 'getTwoFactorAuth')) {
      return $this->handleTwoFactorAuthVerification($methodInstance, $code, $user, $method);
    }

    return $this->logAndReturnError('Invalid method instance', 'Failed to verify the 2FA code. Please try again.');
  }

  private function logAndReturnError(string $logMessage, string $errorMessage): array
  {
    Log::error($logMessage);
    return $this->errorResponse($errorMessage);
  }

  private function handleTwoFactorAuthVerification($methodInstance, string $code, User $user, string $method): array
  {
    $twoFactorAuth = $methodInstance->getTwoFactorAuth();

    if (!$twoFactorAuth || empty($twoFactorAuth->id)) {
      throw new InvalidArgumentException("Invalid two-factor authentication instance.");
    }

    if ($method === 'qr') {
      return $this->handleQrCodeVerification($methodInstance, $code, $twoFactorAuth);
    } else {
      return $this->handleAlternateVerification($twoFactorAuth, $code, $user, $method);
    }
  }

  private function handleQrCodeVerification($methodInstance, string $code, $twoFactorAuth): array
  {
    if ($methodInstance->validate($code)) {
      return $this->successResponse('Two-factor authentication verified successfully.');
    }

    return $this->errorResponse('Failed to verify the 2FA code. Please try again.');
  }

  private function handleAlternateVerification($twoFactorAuth, string $code, User $user, string $method): array
  {
    // Email codes are stored hashed in two_factor_attempts; EmailTwoFactor checks them.
    if ((new EmailTwoFactor($this->request, $user, $twoFactorAuth))->validate($code)) {
      return $this->successResponse('Two-factor authentication code verified.');
    }

    return $this->errorResponse('Failed to verify the 2FA code. Please try again.');
  }

  private function codeExpired(string $expiresAt): bool
  {
    return now()->greaterThanOrEqualTo($expiresAt);
  }

  public function enable(User $user, string $method): array
  {
    Log::info('Entered enable method', ['user_id' => $user->id, 'method' => $method]);

    try {
      $existing2FA = $this->checkExisting2FA($user, $method);

      if ($existing2FA && $existing2FA->is_enabled) {
        return $this->errorResponse('2FA is already enabled for this method.');
      }

      $twoFactorAuth = $existing2FA ?? $this->createTwoFactorAuthentication($user, $method);

      $methodResponse = $this->getMethod($method, $user, 'setup');
      if (!$methodResponse['status']) {
        throw new Exception($methodResponse['message']);
      }

      $methodInstance = $methodResponse['methodInstance'];
      $setupData = $methodInstance->getSetupData();

      if ($method === 'qr' && empty($setupData['qr_code_url'])) {
        throw new Exception('Failed to generate QR code URL');
      }

      return $this->successResponse('Setup initialized successfully. Please proceed with verification.', [
        'setupData' => $setupData
      ]);

    } catch (Exception $e) {
      return $this->logExceptionAndReturnError('Failed to enable 2FA', $user, $method, $e);
    }
  }

  public function checkExisting2FA(User $user, string $method): ?TwoFactorAuthentication
  {
    return TwoFactorAuthentication::where('user_id', $user->id)
      ->where('method', $method)
      ->first();
  }

  private function createTwoFactorAuthentication(User $user, string $method)
  {
    return TwoFactorAuthentication::create([
      'user_id' => $user->id,
      'method' => $method,
      'is_enabled' => false,
      'settings' => [],
      'backup_codes' => []
    ]);
  }

  private function logExceptionAndReturnError(string $logMessage, User $user, string $method, Exception $e): array
  {
    Log::error($logMessage, [
      'user_id' => $user->id,
      'method' => $method,
      'error' => $e->getMessage(),
      'trace' => $e->getTraceAsString()
    ]);

    return $this->errorResponse('Failed to initialize 2FA setup: ' . $e->getMessage());
  }


  private function generateTotpUri(string $userIdentifier, string $secret, string $issuer): string
  {
    $issuer = rawurlencode($issuer);
    $userIdentifier = rawurlencode($userIdentifier);
    return "otpauth://totp/{$issuer}:{$userIdentifier}?secret={$secret}&issuer={$issuer}";
  }

  private function generateQrCode(string $totpUri): string
  {
    $renderer = new ImageRenderer(
      new RendererStyle(400),
      new ImagickImageBackEnd()
    );

    $writer = new Writer($renderer);
    $qrCode = $writer->writeString($totpUri);

    return 'data:image/png;base64,' . base64_encode($qrCode);
  }

  private function getMethodInstance(string $method, User $user, TwoFactorAuthentication $twoFactorAuth)
  {
    if (!isset($this->methodMap[$method])) {
      throw new InvalidArgumentException("Invalid 2FA method: {$method}");
    }

    $className = $this->methodMap[$method];
    return new $className($this->request, $user, $twoFactorAuth);
  }
}
