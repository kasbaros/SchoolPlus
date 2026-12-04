<?php

namespace App\Models;

use App\Casts\SafeDateCast;
use App\Casts\SafeDateTimeCast;
use App\Models\Scopes\SchoolScope;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
  use HasFactory;
  use \App\Traits\AuditsChanges;

  /** Audit trail settings, read by AuditsChanges. */
  protected array $auditLog = ['name' => 'students', 'except' => ['fees_balance', 'current_amount_due', 'current_study_term', 'current_term_id'], 'needs_user' => true];

  protected $fillable = [
    'student_code',
    'legacy_code',
    'combination_id',
    'extra_elective_allowed',
    'first_name',
    'surname',
    'other_names',
    'class_id',
    'school_id',
    'current_amount_due',
    'current_study_term',
    'current_term_id',
    'fees_balance',
    'new_continuing',
    'gender',
    'date_of_birth',
    'student_type',
    'nationality',
    'religion',
    'district',
    'section',
    'house',
    'NIN',
    'LIN',
    'parent_guardian',
    'parent_guardian_contact',
    'deactivated',
    'alumni',
    'deactivation_reason',
    'reactivation_reason',
    'deactivated_at',
    'reactivated_at',
    'deactivated_by',
    'reactivated_by',
  ];

  protected $casts = [
    'date_of_birth' => SafeDateCast::class,
    'alumni' => 'boolean',
    'deactivated' => 'boolean',
    'deactivated_at' => SafeDateTimeCast::class,
    'reactivated_at' => SafeDateTimeCast::class,
  ];

  protected $appends = ['adjustments'];
  private mixed $current_study_term;

  public static function findForSchool($id, $schoolId = null)
  {
    $schoolId = $schoolId ?? auth()->user()?->school_id;

    return static::where('school_id', $schoolId)->findOrFail($id);
  }

  protected static function booted(): void
  {
    static::addGlobalScope(new SchoolScope);

    static::addGlobalScope('active', function (Builder $builder) {
      $builder->where('deactivated', false);
    });
  }

  /**
   * Boot method to add model event listeners
   */
  protected static function boot(): void
  {
    parent::boot();

    // Validate before creating
    static::creating(function ($student) {
      static::validateStudentCode($student);
    });

    // Validate before updating
    static::updating(function ($student) {
      static::validateStudentCode($student);
    });
  }

  /**
   * Ensure at least one of student_code or legacy_code is present
   * @throws Exception
   */
  protected static function validateStudentCode($student): void
  {
    if (empty($student->student_code) && empty($student->legacy_code)) {
      throw new Exception(
        'Student must have either a student_code or legacy_code. ' .
        'Both cannot be NULL.'
      );
    }

    // Optional: Prevent both from being set
    if (!empty($student->student_code) && !empty($student->legacy_code)) {
      throw new Exception(
        'Student cannot have both student_code and legacy_code. ' .
        'Please use only one identifier type.'
      );
    }
  }

  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function statements(): HasMany
  {
    return $this->hasMany(StudentStatement::class);
  }

  public function class(): BelongsTo
  {
    return $this->belongsTo(Classes::class);
  }

  public function fees(): HasOne
  {
    return $this->hasOne(Fees::class);
  }

  /**
   * Attendance records for this student
   */
  public function attendances(): HasMany
  {
    return $this->hasMany(Attendance::class, 'student_id');
  }

  /**
   * Fee payment/transaction records for this student
   * Note: These are rows from the Fees model/table linked by student_id
   */
  public function feePayments(): HasMany
  {
    return $this->hasMany(Fees::class, 'student_id');
  }

  public function getFullNameAttribute(): string
  {
    $firstName = trim($this->first_name ?? '');
    $surname = trim($this->surname ?? '');
    $otherNames = trim($this->other_names ?? '');

    $fullName = $firstName;

    if ($surname) {
      $fullName .= $fullName ? " {$surname}" : $surname;
    }

    if ($otherNames) {
      $fullName .= $fullName ? " ({$otherNames})" : $otherNames;
    }

    return $fullName ?: 'Unnamed Student';
  }

  public function getFormattedClassNameAttribute(): string
  {
    $levelMapping = [
      1 => 'Baby',
      2 => 'Middle',
      3 => 'Top',
      4 => 'P1',
      5 => 'P2',
      6 => 'P3',
      7 => 'P4',
      8 => 'P5',
      9 => 'P6',
      10 => 'P7',
      11 => 'S1',
      12 => 'S2',
      13 => 'S3',
      14 => 'S4',
      15 => 'S5',
      16 => 'S6',
      17 => 'First Year',
      18 => 'Second Year',
      19 => 'Third Year',
      20 => 'Fourth Year',
    ];

    if ($this->class) {
      $level = $this->class->level;
      $name = $this->class->name;

      $humanReadableLevel = $levelMapping[$level] ?? 'Unknown Level';

      return "{$humanReadableLevel} - {$name}";
    }

    return 'Class Not Assigned';
  }

  public function getClassLevelAttribute(): string
  {
    return $this->class ? $this->class->level : 'Level Not Assigned';
  }

  public function scopeWithDeactivated($query)
  {
    return $query->withoutGlobalScope('active');
  }

  public function scopeDeactivated($query)
  {
    return $query->withoutGlobalScope('active')->where('deactivated', true);
  }

  public function siblings(): HasMany
  {
    return $this->hasMany(Sibling::class);
  }

  public function medicalRecords(): HasMany
  {
    return $this->hasMany(StudentMedicalRecord::class);
  }

  public function transportRecords(): HasMany
  {
    return $this->hasMany(StudentTransportRecord::class);
  }

  public function promotions(): HasMany
  {
    return $this->hasMany(Promotion::class);
  }

  public function currentClass(): BelongsTo
  {
    return $this->belongsTo(Classes::class, 'class_id');
  }

  public function currentTermFees(): HasOne|Builder
  {
    return $this->hasOne(Fees::class)
      ->whereHas('term', function ($q) {
        $q->where('is_current', 1);
      });
  }

  public function currentTerm(): BelongsTo
  {
    return $this->belongsTo(Term::class, 'current_term_id');
  }

  public function getScholarSegmentAttribute()
  {
    return $this->student_type;
  }

  public function getAdjustmentsAttribute()
  {
    return $this->attributes['adjustments'] ?? [];
  }

  public function setAdjustmentsAttribute($value): void
  {
    $this->attributes['adjustments'] = $value;
  }

  public function hasActiveInterventions(): bool
  {
    return $this->activeInterventions()->exists();
  }

  public function activeInterventions(): HasMany
  {
    return $this->academicInterventions()->whereIn('status', ['planned', 'active']);
  }

  public function academicInterventions(): HasMany
  {
    return $this->hasMany(AcademicIntervention::class);
  }

  public function getInterventionSummaryAttribute(): array
  {
    $interventions = $this->academicInterventions;

    return [
      'total' => $interventions->count(),
      'active' => $interventions->whereIn('status', ['planned', 'active'])->count(),
      'completed' => $interventions->where('status', 'completed')->count(),
      'successful' => $interventions->whereIn('success_level', ['successful', 'highly_successful'])->count(),
      'current_priority' => $interventions->whereIn('status', ['planned', 'active'])->max('priority_level'),
    ];
  }

  /**
   * Get the user who deactivated this student
   */
  public function deactivatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'deactivated_by');
  }

  /**
   * Get the user who reactivated this student
   */
  public function reactivatedBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'reactivated_by');
  }

  /**
   * Deactivate the student with full audit trail
   */
  public function deactivateWithAudit(string $reason, array $metadata = null): bool
  {
    $this->update([
      'deactivated' => true,
      'deactivation_reason' => $reason,
      'deactivated_at' => now(),
      'deactivated_by' => auth()->id(),
    ]);

    // Log the deactivation
    DeactivationLog::logDeactivation(
      'student',
      $this->id,
      $this->full_name,
      $reason,
      $metadata
    );

    return true;
  }

  /**
   * Reactivate the student with full audit trail
   */
  public function reactivateWithAudit(string $reason, array $metadata = null): bool
  {
    $this->update([
      'deactivated' => false,
      'deactivation_reason' => null,
      'reactivation_reason' => $reason,
      'reactivated_at' => now(),
      'reactivated_by' => auth()->id(),
    ]);

    // Log the reactivation
    DeactivationLog::logReactivation(
      'student',
      $this->id,
      $this->full_name,
      $reason,
      $metadata
    );

    return true;
  }

  /**
   * Get deactivation status with details
   */
  public function getDeactivationStatusAttribute(): array
  {
    return [
      'is_deactivated' => $this->deactivated,
      'deactivated_at' => $this->deactivated_at,
      'deactivation_reason' => $this->deactivation_reason,
      'deactivated_by_name' => $this->deactivatedBy?->name,
      'reactivated_at' => $this->reactivated_at,
      'reactivation_reason' => $this->reactivation_reason,
      'reactivated_by_name' => $this->reactivatedBy?->name,
      'total_deactivations' => $this->deactivationLogs()->count(),
    ];
  }

  /**
   * Get all deactivation logs for this student
   */
  public function deactivationLogs(): HasMany
  {
    return $this->hasMany(DeactivationLog::class, 'entity_id')
      ->where('entity_type', 'student')
      ->orderBy('performed_at', 'desc');
  }

  /**
   * Get the display code (prefer legacy_code if available)
   */
  public function getDisplayCodeAttribute(): string
  {
    return $this->legacy_code ?? $this->student_code ?? 'NO-CODE';
  }

  /**
   * Check if student uses legacy code
   */
  public function hasLegacyCode(): bool
  {
    return !empty($this->legacy_code);
  }

  /**
   * Check if student uses canonical code
   */
  public function hasCanonicalCode(): bool
  {
    return !empty($this->student_code);
  }

  // =========================================================================
  // FINANCIAL AID RELATIONSHIPS
  // =========================================================================

  /**
   * Get financial aid that should auto-apply
   */
  public function autoApplyFinancialAid(): HasMany
  {
    return $this->activeFinancialAid()->where('auto_apply', true);
  }

  /**
   * Get active financial aid awards
   */
  public function activeFinancialAid(): HasMany
  {
    return $this->financialAid()->where('status', 'active');
  }

  /**
   * Get all financial aid awards for this student
   */
  public function financialAid(): HasMany
  {
    return $this->hasMany(StudentFinancialAid::class);
  }

  /**
   * Check if student has any active financial aid
   */
  public function hasActiveFinancialAid(): bool
  {
    return $this->activeFinancialAid()->exists();
  }

  /**
   * Get total financial aid received for a term
   */
  public function getTotalAidForTerm(int $termId): float
  {
    return (float)$this->financialAidDisbursements()
      ->where('term_id', $termId)
      ->where('is_reversed', false)
      ->sum('amount');
  }

  /**
   * Get all financial aid disbursements
   */
  public function financialAidDisbursements(): HasMany
  {
    return $this->hasMany(FinancialAidDisbursement::class);
  }


  /** A-level subject combination (S5–S6). */
  public function combination(): BelongsTo
  {
    return $this->belongsTo(SubjectCombination::class, 'combination_id');
  }

  public function studentSubjects(): HasMany
  {
    return $this->hasMany(StudentSubject::class);
  }
}
