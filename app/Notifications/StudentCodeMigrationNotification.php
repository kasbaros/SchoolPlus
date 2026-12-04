<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentCodeMigrationNotification extends Notification
{
  use Queueable;

  protected $oldCode;
  protected $newCode;
  protected $studentName;
  protected $schoolName;

  public function __construct($oldCode, $newCode, $studentName, $schoolName)
  {
    $this->oldCode = $oldCode;
    $this->newCode = $newCode;
    $this->studentName = $studentName;
    $this->schoolName = $schoolName;
  }

  public function via($notifiable): array
  {
    return ['database', 'broadcast', 'mail'];
  }

  public function toMail($notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject('Student Code Updated')
      ->line("Student code has been updated for {$this->studentName}")
      ->line("Old Code: {$this->oldCode}")
      ->line("New Code: {$this->newCode}")
      ->line("School: {$this->schoolName}")
      ->action('View Details', url('/students/show/' . $notifiable->id));
  }

  public function toDatabase($notifiable): array
  {
    return [
      'title' => 'Student Code Updated',
      'student_name' => $this->studentName,
      'old_code' => $this->oldCode,
      'new_code' => $this->newCode,
      'school_name' => $this->schoolName,
      'type' => 'student_code_migration'
    ];
  }

  public function toBroadcast($notifiable): BroadcastMessage
  {
    return new BroadcastMessage([
      'title' => 'Student Code Updated',
      'student_name' => $this->studentName,
      'old_code' => $this->oldCode,
      'new_code' => $this->newCode,
      'school_name' => $this->schoolName,
      'type' => 'student_code_migration'
    ]);
  }
}
