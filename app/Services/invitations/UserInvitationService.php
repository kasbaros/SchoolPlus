<?php

namespace App\Services\invitations;

use App\Mail\UserInvitation;
use App\Models\Invitation;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserInvitationService
{
  public function inviteTeachers(array $teacherIds): Collection
  {
    return collect($teacherIds)->map(function ($teacherId) {
      return $this->inviteTeacher($teacherId);
    })->filter();
  }

  public function inviteTeacher(string $email, int $roleId): ?Invitation
  {
    Log::debug('inviteTeacher method called', [
      'email' => $email,
      'role_id' => $roleId,
      'mail_driver' => config('mail.default'),
      'mail_host' => config('mail.mailers.' . config('mail.default') . '.host'),
      'from_address' => config('mail.from.address'),
    ]);

    try {
      $existingInvitation = Invitation::where('email', $email)
        ->whereNull('accepted_at')
        ->where('expires_at', '>', now())
        ->first();

      if ($existingInvitation) {
        Log::info('Existing invitation found', ['invitation_id' => $existingInvitation->id]);
        return null;
      }

      Log::debug('Creating new invitation');

      $invitation = Invitation::create([
        'email' => $email,
        'school_id' => auth()->user()->school_id,
        'token' => $token = Str::random(32),
        'role_id' => $roleId,
        'expires_at' => now()->addDays(7)
      ]);

      Log::debug('Invitation created', [
        'invitation_id' => $invitation->id,
        'token' => $token,
        'accept_url' => route('invitation.show', $token)
      ]);

      try {
        Log::debug('Attempting to send email', [
          'to' => $email,
          'subject' => 'You have been invited to join SchoolPlus'
        ]);

        $result = Mail::to($email)->queue(new UserInvitation($invitation));

        Log::info('Mail dispatched to queue', [
          'email' => $email,
          'result' => $result,
          'queue_connection' => config('queue.default')
        ]);
      } catch (Exception $e) {
        Log::error('Failed to send email', [
          'message' => $e->getMessage(),
          'code' => $e->getCode(),
          'file' => $e->getFile(),
          'line' => $e->getLine(),
          'trace' => $e->getTraceAsString()
        ]);
      }

      return $invitation;
    } catch (Exception $e) {
      Log::error('Exception in inviteTeacher method', [
        'message' => $e->getMessage(),
        'code' => $e->getCode(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
      ]);

      throw $e;
    }
  }

  public function validateInvitation(string $token): ?Invitation
  {
    return Invitation::where('token', $token)
      ->where('expires_at', '>', now())
      ->whereNull('accepted_at')
      ->first();
  }
}
