<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'year',
        'status',
        'closed_at',
        'closed_by',
        'closure_notes',
        'closure_summary',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
        'closure_summary' => 'array',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new SchoolScope);
    }

    /**
     * Relationships
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * Check if a specific academic year is closed for a school
     */
    public static function isClosed(int $schoolId, string $year): bool
    {
        return self::where('school_id', $schoolId)
            ->where('year', $year)
            ->where('status', 'closed')
            ->exists();
    }

    /**
     * Get the academic year record for a school and year
     */
    public static function getYear(int $schoolId, string $year): ?self
    {
        return self::where('school_id', $schoolId)
            ->where('year', $year)
            ->first();
    }

    /**
     * Get all closed years for a school
     */
    public static function getClosedYears(int $schoolId): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('school_id', $schoolId)
            ->where('status', 'closed')
            ->orderBy('year', 'desc')
            ->get();
    }

    /**
     * Get all active years for a school
     */
    public static function getActiveYears(int $schoolId): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('school_id', $schoolId)
            ->where('status', 'active')
            ->orderBy('year', 'desc')
            ->get();
    }

    /**
     * Check if year can be closed
     */
    public function canBeClosed(): array
    {
        $issues = [];

        // Check if all 3 terms exist
        $termCount = Term::where('school_id', $this->school_id)
            ->where('academic_year', $this->year)
            ->count();

        if ($termCount < 3) {
            $issues[] = "Only {$termCount} term(s) defined. All 3 terms must exist before closing the year.";
        }

        // Check if 3rd term has ended
        $thirdTerm = Term::where('school_id', $this->school_id)
            ->where('academic_year', $this->year)
            ->where('type', '3rd Term')
            ->first();

        if ($thirdTerm && now()->lessThan($thirdTerm->end_date)) {
            $issues[] = "3rd Term has not ended yet (ends on {$thirdTerm->end_date->format('Y-m-d')}).";
        }

        if (!$thirdTerm) {
            $issues[] = "3rd Term not found for this academic year.";
        }

        return [
            'can_close' => empty($issues),
            'issues' => $issues,
        ];
    }

    /**
     * Get year closure summary statistics
     */
    public function generateClosureSummary(): array
    {
        $terms = Term::where('school_id', $this->school_id)
            ->where('academic_year', $this->year)
            ->pluck('id');

        $totalStudents = Student::where('school_id', $this->school_id)
            ->where('deactivated', 0)
            ->count();

        $totalFeesExpected = DB::table('fees')
            ->whereIn('term_id', $terms)
            ->sum('expected_amount');

        $totalFeesPaid = DB::table('fees')
            ->whereIn('term_id', $terms)
            ->sum('amount_paid');

        $outstandingBalance = DB::table('fees')
            ->whereIn('term_id', $terms)
            ->sum('amount_due');

        $excessAmount = DB::table('fees')
            ->whereIn('term_id', $terms)
            ->sum('excess_amount');

        // Promotion rows are saved under the year students move INTO.
        $moves = is_numeric($this->year)
            ? DB::table('promotions')
                ->where('school_id', $this->school_id)
                ->where('academic_year', (string) ((int) $this->year + 1))
                ->selectRaw('status, count(*) as n')
                ->groupBy('status')
                ->pluck('n', 'status')
            : collect();

        return [
            'total_students' => $totalStudents,
            'total_fees_expected' => $totalFeesExpected,
            'total_fees_paid' => $totalFeesPaid,
            'outstanding_balance' => $outstandingBalance,
            'excess_amount' => $excessAmount,
            'collection_rate' => $totalFeesExpected > 0 ? round(($totalFeesPaid / $totalFeesExpected) * 100, 2) : 0,
            'students_promoted' => (int) ($moves['promoted'] ?? 0),
            'students_retained' => (int) ($moves['retained'] ?? 0),
            'students_graduated' => (int) ($moves['graduated'] ?? 0),
            'closure_date' => now()->toDateTimeString(),
        ];
    }

    /**
     * Scopes
     */
    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
