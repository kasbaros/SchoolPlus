<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Models\Scopes\SchoolScope;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Log;

class Attendance extends Model
{
  use SoftDeletes;

  public const SESSION_MORNING = 'morning';
  public const SESSION_AFTERNOON = 'afternoon';
  public const SESSION_FULL_DAY = 'full_day';
  public const STATUS_PRESENT = 'present';
  public const STATUS_ABSENT = 'absent';
  public const STATUS_LATE = 'late';
  public const STATUS_EXCUSED = 'excused';
  public const STATUS_HALF_DAY = 'half_day';
  protected $table = 'attendance';
  protected $fillable = [
    'student_id',
    'class_id',
    'teacher_id',
    'date',
    'check_in_time',
    'check_out_time',
    'status',
    'remarks',
    'absence_reason',
    'is_approved',
    'supporting_document',
    'session',
    'school_id',
    'marked_by',
    'updated_by'
  ];
  protected $casts = [
    'date' => SafeDateCast::class,
    'is_approved' => 'boolean',
  ];

  public static function getSessions(): array
  {
    return [
      self::SESSION_MORNING => 'Morning',
      self::SESSION_AFTERNOON => 'Afternoon',
      self::SESSION_FULL_DAY => 'Full Day',
    ];
  }

  public static function getStatuses(): array
  {
    return [
      self::STATUS_PRESENT => 'Present',
      self::STATUS_ABSENT => 'Absent',
      self::STATUS_LATE => 'Late',
      self::STATUS_EXCUSED => 'Excused',
      self::STATUS_HALF_DAY => 'Half Day',
    ];
  }

  public static function getClassAttendanceForDate(int $classId, string $date, string $session = self::SESSION_FULL_DAY): array
  {
    $students = Student::where('class_id', $classId)
      ->where('deactivated', false)
      ->orderBy('first_name')
      ->orderBy('surname')
      ->get();

    $markedAttendance = self::where('class_id', $classId)
      ->whereDate('date', $date)
      ->where('session', $session)
      ->get()
      ->keyBy('student_id');

    return $students->map(function ($student) use ($markedAttendance) {
      $attendance = $markedAttendance->get($student->id);

      return [
        'student' => $student,
        'attendance' => $attendance,
        'is_marked' => $attendance !== null,
        'status' => $attendance?->status,
        'remarks' => $attendance?->remarks,
        'absence_reason' => $attendance?->absence_reason,
      ];
    })->toArray();
  }

  public static function markBulkAttendance(array $attendanceData): array
  {
    $results = ['success' => [], 'failed' => []];

    foreach ($attendanceData as $data) {
      try {
        // Validate required fields
        if (empty($data['teacher_id'])) {
          throw new Exception('Teacher ID is required');
        }

        $attendance = self::updateOrCreate(
          [
            'student_id' => $data['student_id'],
            'date' => $data['date'],
            'session' => $data['session'],
          ],
          array_merge($data, [
            'updated_by' => auth()->id(),
            'marked_by' => $data['marked_by'] ?? auth()->id(),
          ])
        );

        $results['success'][] = $attendance;
      } catch (Exception $e) {
        Log::error('Failed to mark attendance for student', [
          'student_id' => $data['student_id'] ?? 'unknown',
          'error' => $e->getMessage(),
        ]);

        $results['failed'][] = [
          'student_id' => $data['student_id'] ?? 'unknown',
          'error' => $e->getMessage(),
        ];
      }
    }

    return $results;
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_id');
  }

  public function teacher(): BelongsTo
  {
    return $this->belongsTo(Teacher::class);
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  // Scopes

  public function markedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'marked_by');
  }

  public function updatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'updated_by');
  }

  public function scopeForDate($query, $date)
  {
    return $query->whereDate('date', $date);
  }

  public function scopeForSession($query, string $session)
  {
    return $query->where('session', $session);
  }

  public function scopeForClass($query, int $classId)
  {
    return $query->where('class_id', $classId);
  }

  public function scopePresent($query)
  {
    return $query->where('status', self::STATUS_PRESENT);
  }

  // Helper Methods

  public function scopeAbsent($query)
  {
    return $query->where('status', self::STATUS_ABSENT);
  }

  public function scopeLatest($query)
  {
    return $query->orderBy('date', 'desc')->orderBy('created_at', 'desc');
  }

  // Static Helper Methods

  public function getStatusBadgeClass(): string
  {
    return match ($this->status) {
      self::STATUS_PRESENT => 'bg-success',
      self::STATUS_ABSENT => 'bg-danger',
      self::STATUS_LATE => 'bg-warning',
      self::STATUS_EXCUSED => 'bg-info',
      self::STATUS_HALF_DAY => 'bg-secondary',
      default => 'bg-secondary',
    };
  }

  public function isMarkedToday(): bool
  {
    return $this->date->isToday();
  }
}
