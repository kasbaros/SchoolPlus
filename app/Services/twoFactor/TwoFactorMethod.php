<?php

namespace App\Services\twoFactor;

use App\Models\TwoFactorAuthentication;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;



abstract class TwoFactorMethod
{
  protected User $user;
  protected TwoFactorAuthentication $twoFactorAuth;
  protected Request $request;

  public function __construct(Request $request, User $user, TwoFactorAuthentication $twoFactorAuth)
  {
    Log::info('Initializing TwoFactorMethod', [
      'user_id' => $user->id,
      'method' => get_class($this),
      'two_factor_id' => $twoFactorAuth->id,
    ]);

    $this->request = $request;
    $this->user = $user;
    $this->twoFactorAuth = $twoFactorAuth;
  }



  public function getTwoFactorAuth(): TwoFactorAuthentication
  {
    return $this->twoFactorAuth;
  }



  abstract public function generate(): string;



  abstract public function send(string $code): bool;



  abstract public function validate(string $code): bool;



  abstract public function getSetupData(): array;



  public function getId(): int
  {
    return $this->twoFactorAuth->id;
  }



  public function isSetUp(): bool
  {
    return !empty($this->twoFactorAuth->settings);
  }



  public function revoke(): bool
  {
    $this->twoFactorAuth->settings = [];
    $this->twoFactorAuth->is_enabled = false;

    return $this->twoFactorAuth->save();
  }



  public function generateBackupCodes(int $count = 8): array
  {
    $codes = $this->generateRandomCodes($count);
    $this->storeBackupCodes($codes);
    return $codes;
  }



  private function generateRandomCodes(int $count): array
  {
    $codes = [];
    for ($i = 0; $i < $count; $i++) {
      $codes[] = Str::random(16);
    }
    return $codes;
  }



  private function storeBackupCodes(array $codes): void
  {
    $this->twoFactorAuth->settings = array_merge(
      $this->twoFactorAuth->settings ?? [],
      ['backup_codes' => array_map(fn($code) => hash('sha256', $code), $codes)]
    );

    $this->twoFactorAuth->save();
  }



  public function verifyBackupCode(string $code): bool
  {
    $hashedCodes = $this->twoFactorAuth->settings['backup_codes'] ?? [];
    $hashedInput = hash('sha256', $code);

    foreach ($hashedCodes as $index => $hashedCode) {
      if (hash_equals($hashedCode, $hashedInput)) {
        $this->removeUsedBackupCode($index);
        return true;
      }
    }

    return false;
  }



  private function removeUsedBackupCode(int $index): void
  {
    $hashedCodes = $this->twoFactorAuth->settings['backup_codes'] ?? [];
    unset($hashedCodes[$index]);

    $settings = $this->twoFactorAuth->settings;
    $settings['backup_codes'] = array_values($hashedCodes);
    $this->twoFactorAuth->settings = $settings;
    $this->twoFactorAuth->save();
  }



  protected function getUser(): User
  {
    return $this->user;
  }



  protected function logAttempt(string $code, bool $success): void
  {
    Log::info('2FA attempt', [
      'method' => get_class($this),
      'user_id' => $this->user->id,
      'success' => $success,
      'code_length' => strlen($code)
    ]);
  }
}
