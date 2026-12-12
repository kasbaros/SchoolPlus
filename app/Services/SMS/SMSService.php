<?php

namespace App\Services\SMS;

use Exception;
use Illuminate\Support\Facades\Log;
use Twilio\Exceptions\TwilioException;
use Twilio\Rest\Client;

class SMSService
{
  protected Client $client;
  protected mixed $from;
  protected mixed $driver;

  public function __construct()
  {
    $this->driver = config('services.sms.driver', 'log');

    if ($this->driver === 'twilio') {
      $this->client = new Client(
        config('services.twilio.sid'),
        config('services.twilio.token')
      );
      $this->from = config('services.twilio.from');
    }
  }


  /** True only when messages really leave the system (the "log" driver just writes them to the log). */
  public static function isConnected(): bool
  {
    return config('services.sms.driver') === 'twilio'
      && filled(config('services.twilio.sid')) && filled(config('services.twilio.token')) && filled(config('services.twilio.from'));
  }

  public function sendBulk(array $recipients, string $message, array $options = []): array
  {
    $results = [];
    $successful = 0;
    $failed = 0;

    foreach ($recipients as $recipient) {
      $phone = is_array($recipient) ? $recipient['phone'] : $recipient;
      $customMessage = is_array($recipient) && isset($recipient['message'])
        ? $recipient['message']
        : $message;

      $result = $this->send($phone, $customMessage, $options);
      $results[] = array_merge($result, ['phone' => $phone]);

      if ($result['success']) {
        $successful++;
      } else {
        $failed++;
      }

      if ($this->driver === 'twilio') {
        usleep(100000);
      }
    }

    Log::info('Bulk SMS completed', [
      'total' => count($recipients),
      'successful' => $successful,
      'failed' => $failed
    ]);

    return [
      'total' => count($recipients),
      'successful' => $successful,
      'failed' => $failed,
      'results' => $results
    ];
  }


  public function send(string $to, string $message, array $options = []): array
  {
    try {
      $to = $this->cleanPhoneNumber($to);

      if (!$this->isValidPhoneNumber($to)) {
        throw new Exception('Invalid phone number format: ' . $to);
      }

      switch ($this->driver) {
        case 'twilio':
          return $this->sendViaTwilio($to, $message, $options);

        case 'log':
          return $this->sendViaLog($to, $message, $options);

        default:
          return $this->sendViaLog($to, $message, $options);
      }

    } catch (Exception $e) {
      Log::error('SMS sending failed', [
        'to' => $to,
        'message' => substr($message, 0, 100),
        'error' => $e->getMessage()
      ]);

      return [
        'success' => false,
        'error' => $e->getMessage(),
        'sid' => null
      ];
    }
  }


  private function cleanPhoneNumber(string $phone): string
  {
    $cleaned = preg_replace('/[^\d+]/', '', $phone);

    if (!str_starts_with($cleaned, '+')) {
      if (str_starts_with($cleaned, '0')) {
        $cleaned = '+254' . substr($cleaned, 1);
      } elseif (str_starts_with($cleaned, '254')) {
        $cleaned = '+' . $cleaned;
      } else {
        $cleaned = '+254' . $cleaned;
      }
    }

    return $cleaned;
  }


  private function isValidPhoneNumber(string $phone): bool
  {
    return preg_match('/^\+\d{10,15}$/', $phone);
  }


  private function sendViaTwilio(string $to, string $message, array $options = []): array
  {
    try {
      $twilioMessage = $this->client->messages->create($to, [
        'from' => $this->from,
        'body' => $message,
      ]);

      Log::info('SMS sent successfully via Twilio', [
        'to' => $to,
        'sid' => $twilioMessage->sid,
        'status' => $twilioMessage->status
      ]);

      return [
        'success' => true,
        'sid' => $twilioMessage->sid,
        'status' => $twilioMessage->status,
        'error' => null
      ];

    } catch (TwilioException $e) {
      throw new Exception('Twilio error: ' . $e->getMessage());
    }
  }


  private function sendViaLog(string $to, string $message, array $options = []): array
  {
    Log::info('SMS sent via Log driver', [
      'to' => $to,
      'message' => $message,
      'options' => $options
    ]);

    return [
      'success' => true,
      'sid' => 'log_' . uniqid(),
      'status' => 'sent',
      'error' => null
    ];
  }


  public function getTemplates(): array
  {
    return [
      'fee_reminder' => [
        'name' => 'Fee Payment Reminder',
        'template' => 'Dear parent, this is a reminder that {student_name}\'s school fees of {amount} is due on {due_date}. Please make payment to avoid penalties. - {school_name}'
      ],
      'fee_overdue' => [
        'name' => 'Overdue Fee Notice',
        'template' => 'URGENT: {student_name}\'s school fees of {amount} is now {days_overdue} days overdue. Please make immediate payment to avoid further action. - {school_name}'
      ],
      'attendance_concern' => [
        'name' => 'Attendance Concern',
        'template' => 'Dear parent, we are concerned about {student_name}\'s attendance. They have been absent for {days_absent} days this term. Please contact the school. - {school_name}'
      ],
      'general_notice' => [
        'name' => 'General Notice',
        'template' => 'Dear parent, {message} - {school_name}'
      ],
      'academic_concern' => [
        'name' => 'Academic Performance Notice',
        'template' => 'Dear parent, we would like to discuss {student_name}\'s academic performance. Please schedule a meeting with the class teacher. - {school_name}'
      ]
    ];
  }


  public function processTemplate(string $template, array $variables): string
  {
    foreach ($variables as $key => $value) {
      $template = str_replace('{' . $key . '}', $value, $template);
    }

    return $template;
  }
}
