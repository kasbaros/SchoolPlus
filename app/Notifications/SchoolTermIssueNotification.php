<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchoolTermIssueNotification extends Notification
{
  public string $deduplicationId;
  protected mixed $schoolId;

  public function __construct(protected string $subject, protected string $message, $schoolId = null)
  {
    $this->schoolId = $schoolId;
    $this->deduplicationId = md5($subject . $message . $schoolId);
  }

  public function via($notifiable)
  {
    return ['mail', 'database'];
  }

  public function toMail($notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject($this->subject)
      ->line($this->message);
  }

  public function toDatabase($notifiable): array
  {
    return [
      'subject' => $this->subject,
      'message' => $this->message,
      'type' => 'warning',
      'school_id' => $this->schoolId,
      'dedupe_id' => $this->deduplicationId,
    ];
  }
}
