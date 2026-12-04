<?php

namespace App\Services\audit;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use Throwable;

/**
 * Small entry point for audit events that are not plain model saves
 * (sign-ins, 2FA, role grants). Never throws: an audit write must not break
 * the action it records.
 */
class AuditTrail
{
  public static function record(
    string $logName,
    string $event,
    string $description,
    ?Model $subject = null,
    array $properties = [],
    ?Model $causer = null,
    ?int $schoolId = null
  ): void {
    try {
      $logger = activity($logName)->event($event)->withProperties($properties);

      if ($subject) {
        $logger->performedOn($subject);
      }
      if ($causer) {
        $logger->causedBy($causer);
      } elseif (!auth()->check()) {
        $logger->causedByAnonymous();
      }

      $logger->tap(function (Activity $activity) use ($schoolId) {
        if ($schoolId) {
          $activity->school_id = $schoolId;
        }
      })->log($description);
    } catch (Throwable $e) {
      report($e);
    }
  }

  /** Request context worth keeping on access events. */
  public static function requestContext(): array
  {
    $request = request();

    return [
      'ip' => $request?->ip(),
      'agent' => mb_substr((string) $request?->userAgent(), 0, 200),
    ];
  }

  /** Give every activity row a school: subject first, then causer, then whoever is signed in. */
  public static function fillSchool(Activity $activity): void
  {
    if (!empty($activity->school_id)) {
      return;
    }

    foreach ([$activity->subject, $activity->causer, auth()->user()] as $source) {
      $schoolId = $source?->school_id ?? null;
      if ($schoolId) {
        $activity->school_id = $schoolId;
        return;
      }
    }

    $activity->school_id = config('app.current_school_id');
  }
}
