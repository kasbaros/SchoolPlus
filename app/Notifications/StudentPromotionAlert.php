<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class StudentPromotionAlert extends Notification implements ShouldQueue
{
  use Queueable;

  protected Collection $students;



  public function __construct(Collection $students)
  {
    $this->students = $students;
  }



  public function via(mixed $notifiable): array
  {
    return ['mail', 'database'];
  }



  public function toMail(mixed $notifiable): MailMessage
  {
    $studentList = $this->students->implode('name', ', ');

    return (new MailMessage)
      ->subject('Manual Student Promotion Required')
      ->line('The following students need to be manually promoted:')
      ->line($studentList)
      ->action('Review Now', url('/admin/promotion-review'))
      ->line('Thank you for using our application!');
  }



  public function toArray(mixed $notifiable): array
  {
    return [
      'students' => $this->students->pluck('name')->toArray(),
    ];
  }
}
