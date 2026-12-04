<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCheckIn extends Model
{
  use HasFactory;

  protected $fillable = [
    'attendance_plan_id',
    'student_id',
    'check_in_date',
    'check_in_time',
    'status',
    'reason_for_absence',
    'follow_up_action',
    'notes',
    'checked_by',
    'parent_notified',
    'notification_method',
    'notification_time',
  ];

  protected $casts = [
    'check_in_date' => 'date',
    'check_in_time' => 'datetime',
    'parent_notified' => 'boolean',
    'notification_time' => 'datetime',
  ];


  public static function getStatuses(): array
  {
    return [
      'present' => 'Present',
      'absent' => 'Absent',
      'late' => 'Late',
      'excused' => 'Excused Absence',
    ];
  }

  public static function getFollowUpActions(): array
  {
    return [
      'none' => 'No Action Required',
      'parent_call' => 'Call Parent/Guardian',
      'home_visit' => 'Schedule Home Visit',
      'counseling' => 'Refer to Counseling',
      'meeting' => 'Schedule Parent Meeting',
      'support_services' => 'Connect to Support Services',
    ];
  }

  public function attendancePlan(): BelongsTo
  {
    return $this->belongsTo(AttendancePlan::class);
  }


  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function checkedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'checked_by');
  }

  public function scopeForDate($query, Carbon $date)
  {
    return $query->whereDate('check_in_date', $date);
  }

  public function scopePresent($query)
  {
    return $query->where('status', 'present');
  }


  public function scopeAbsent($query)
  {
    return $query->where('status', 'absent');
  }

  public function scopeLate($query)
  {
    return $query->where('status', 'late');
  }

  public function getStatusBadgeAttribute(): string
  {
    $badges = [
      'present' => 'bg-success',
      'absent' => 'bg-danger',
      'late' => 'bg-warning',
      'excused' => 'bg-info',
    ];

    return $badges[$this->status] ?? 'bg-secondary';
  }

  public function shouldNotifyParent(): bool
  {
    return in_array($this->status, ['absent', 'late']) && !$this->parent_notified;
  }

  public function markParentNotified(string $method = 'phone'): bool
  {
    return $this->update([
      'parent_notified' => true,
      'notification_method' => $method,
      'notification_time' => now(),
    ]);
  }
}
