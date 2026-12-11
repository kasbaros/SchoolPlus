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
     * Check if year can be closed.
     *
     * Blocking: the year has terms, its last term has ended, and none of its terms is still the
     * school's current term. Terms that were never set up (a school that joined mid-year, or
     * one that runs semesters) are reported as a note, not a blocker: past terms can't be
     * back-dated, so demanding them would leave the year impossible to close.
     *
     * Returns can_close + issues (blocking messages, used by closeYear) and checks: one row per
     * check for the preview page: [key, state (pass|fail|note), title, detail].
     */
    public function canBeClosed(): array
    {
        $terms = Term::where('school_id', $this->school_id)
            ->where('academic_year', $this->year)
            ->orderBy('start_date')
            ->get();

        $checks = [];

        if ($terms->isEmpty()) {
            $checks[] = ['terms', 'fail', 'The year has no terms', "Add at least one term for {$this->year} before closing it."];
        } else {
            $last = $terms->filter(fn ($t) => $t->end_date)->sortBy('end_date')->last();
            if (!$last) {
                $checks[] = ['ended', 'fail', 'Term dates are missing', 'Set start and end dates on this year\'s terms.'];
            } elseif (now()->startOfDay()->lte($last->end_date->copy()->startOfDay())) {
                $checks[] = ['ended', 'fail', "{$last->type} has not ended", "It ends on {$last->end_date->format('j M Y')}. A year can close the day after its last term ends."];
            } else {
                $checks[] = ['ended', 'pass', 'The last term has ended', "{$last->type} ended on {$last->end_date->format('j M Y')}."];
            }

            // Only worth raising once the year has ended; before that "has not ended" says it all.
            $ended = $last && now()->startOfDay()->gt($last->end_date->copy()->startOfDay());
            $current = $terms->firstWhere('is_current', true);
            if ($current && $ended) {
                $checks[] = ['current', 'fail', "{$current->type} is still the current term", 'New payments still go into this year. Add the next term; once it starts it becomes current and this year can close.'];
            } elseif (!$current) {
                $checks[] = ['current', 'pass', 'No term in this year is current', 'New payments go to a later term.'];
            }

            $isTertiary = optional(School::find($this->school_id))->type === 'tertiary';
            $expected = $isTertiary ? ['1st Semester', '2nd Semester'] : ['1st Term', '2nd Term', '3rd Term'];
            $missing = array_values(array_diff($expected, $terms->pluck('type')->all()));
            if ($missing) {
                $checks[] = ['missing', 'note', implode(' and ', $missing) . (count($missing) === 1 ? ' was' : ' were') . ' never set up',
                    'Nothing was recorded for ' . (count($missing) === 1 ? 'it' : 'them') . ' on SchoolPlus. Past terms cannot be added, so the year closes with the terms it has.'];
            }
        }

        $issues = collect($checks)->where(1, 'fail')->map(fn ($c) => $c[2] . '. ' . $c[3])->values()->all();

        return [
            'can_close' => empty($issues),
            'issues' => $issues,
            'checks' => $checks,
        ];
    }

    /**
     * The school's next academic year that has terms, e.g. 2027 for a school that skipped 2026.
     * Promotions are saved under the year students move into, so this is where to look for them.
     */
    public function nextYearWithTerms(): ?string
    {
        if (!is_numeric($this->year)) {
            return null;
        }

        $next = Term::where('school_id', $this->school_id)
            ->whereRaw('CAST(academic_year AS UNSIGNED) > ?', [(int) $this->year])
            ->min(DB::raw('CAST(academic_year AS UNSIGNED)'));

        return $next ? (string) $next : null;
    }

    /**
     * Students billed in this year's terms: who was actually at the school that year.
     */
    public function enrolledStudentIds(): \Illuminate\Support\Collection
    {
        $terms = Term::where('school_id', $this->school_id)
            ->where('academic_year', $this->year)
            ->pluck('id');

        return DB::table('fees')->whereIn('term_id', $terms)->distinct()->pluck('student_id');
    }

    /**
     * Get year closure summary statistics
     */
    public function generateClosureSummary(): array
    {
        $terms = Term::where('school_id', $this->school_id)
            ->where('academic_year', $this->year)
            ->pluck('id');

        $totalStudents = $this->enrolledStudentIds()->count();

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

        // Promotion rows are saved under the year students move INTO: the next year that has terms.
        $nextYear = $this->nextYearWithTerms();
        $moves = $nextYear
            ? DB::table('promotions')
                ->where('school_id', $this->school_id)
                ->where('academic_year', $nextYear)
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
            'next_year' => $nextYear,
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
