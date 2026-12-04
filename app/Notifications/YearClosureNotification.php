<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class YearClosureNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public string $year;
    public array $summary;
    public int $schoolId;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $year, array $summary, int $schoolId)
    {
        $this->year = $year;
        $this->summary = $summary;
        $this->schoolId = $schoolId;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $collectionRate = $this->summary['collection_rate'] ?? 0;
        $totalStudents = $this->summary['total_students'] ?? 0;
        $promoted = $this->summary['students_promoted'] ?? 0;
        $graduated = $this->summary['students_graduated'] ?? 0;
        $retained = $this->summary['students_retained'] ?? 0;

        return (new MailMessage)
            ->subject("Academic Year {$this->year} Has Been Closed")
            ->greeting("Hello {$notifiable->name},")
            ->line("The academic year {$this->year} has been officially closed.")
            ->line("**Year Summary:**")
            ->line("- Total Students: {$totalStudents}")
            ->line("- Fees Collection Rate: {$collectionRate}%")
            ->line("- Students Promoted: {$promoted}")
            ->line("- Students Repeating: {$retained}")
            ->line("- Students Graduated: {$graduated}")
            ->line("- Outstanding Balance: " . number_format($this->summary['outstanding_balance'] ?? 0) . " UGX")
            ->line("**Important:** Data from this academic year is now read-only and cannot be modified.")
            ->action('View Year Details', url("/schools/{$this->schoolId}/academic-years/{$this->year}"))
            ->line('Thank you for using our school management system.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'year' => $this->year,
            'summary' => $this->summary,
            'school_id' => $this->schoolId,
            'message' => "Academic year {$this->year} has been closed.",
        ];
    }
}
