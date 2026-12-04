<?php

namespace App\Traits;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Audit-trail logging for a model: only real changes, never empty saves.
 *
 * A model can tune it with:
 *   protected array $auditLog = ['name' => 'students', 'only' => [...], 'except' => [...], 'needs_user' => true];
 *
 * 'needs_user' skips events with nobody signed in (term transitions, queue jobs,
 * console commands), which keeps system-generated ledger rows out of the trail.
 * The school is filled in by AuditTrail::fillSchool when the row is written.
 */
trait AuditsChanges
{
  use LogsActivity {
    shouldLogEvent as protected spatieShouldLogEvent;
  }

  public function getActivitylogOptions(): LogOptions
  {
    $config = property_exists($this, 'auditLog') ? $this->auditLog : [];
    $only = $config['only'] ?? $this->getFillable();
    $except = array_merge(['school_id', 'updated_at', 'created_at'], $config['except'] ?? []);

    return LogOptions::defaults()
      ->useLogName($config['name'] ?? 'records')
      ->logOnly(array_values(array_diff($only, $except)))
      ->logOnlyDirty()
      ->dontSubmitEmptyLogs();
  }

  protected function shouldLogEvent(string $eventName): bool
  {
    $config = property_exists($this, 'auditLog') ? $this->auditLog : [];

    if (($config['needs_user'] ?? false) && !auth()->check()) {
      return false;
    }

    return $this->spatieShouldLogEvent($eventName);
  }
}
