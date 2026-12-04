<?php

namespace App\Services\academic;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Term;
use App\Models\User;
use App\Notifications\YearClosureNotification;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class YearClosureService
{
    /**
     * Close an academic year for a school
     *
     * @param int $schoolId
     * @param string $year
     * @param int $userId User performing the closure
     * @param string|null $notes
     * @return array
     * @throws Exception
     */
    public function closeYear(int $schoolId, string $year, int $userId, ?string $notes = null): array
    {
        DB::beginTransaction();
        try {
            // Get or create academic year record
            $academicYear = AcademicYear::firstOrCreate(
                [
                    'school_id' => $schoolId,
                    'year' => $year,
                ],
                [
                    'status' => 'active',
                ]
            );

            // Check if already closed
            if ($academicYear->status === 'closed') {
                throw new Exception("Academic year {$year} is already closed.");
            }

            // Validate that year can be closed
            $validation = $academicYear->canBeClosed();
            if (!$validation['can_close']) {
                throw new Exception(
                    "Cannot close academic year {$year}. Issues found:\n" .
                    implode("\n", $validation['issues'])
                );
            }

            // Generate closure summary
            $summary = $academicYear->generateClosureSummary();

            // Update academic year status
            $academicYear->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $userId,
                'closure_notes' => $notes,
                'closure_summary' => $summary,
            ]);

            // Log the closure
            Log::info('Academic year closed', [
                'school_id' => $schoolId,
                'year' => $year,
                'closed_by' => $userId,
                'summary' => $summary,
            ]);

            // Notify school admins
            $this->notifyAdmins($schoolId, $year, $summary);

            DB::commit();

            return [
                'success' => true,
                'message' => "Academic year {$year} has been successfully closed.",
                'summary' => $summary,
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to close academic year', [
                'school_id' => $schoolId,
                'year' => $year,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Reopen a closed academic year (admin only)
     *
     * @param int $schoolId
     * @param string $year
     * @param int $userId
     * @param string $reason
     * @return array
     * @throws Exception
     */
    public function reopenYear(int $schoolId, string $year, int $userId, string $reason): array
    {
        DB::beginTransaction();
        try {
            $academicYear = AcademicYear::where('school_id', $schoolId)
                ->where('year', $year)
                ->first();

            if (!$academicYear) {
                throw new Exception("Academic year {$year} not found.");
            }

            if ($academicYear->status === 'active') {
                throw new Exception("Academic year {$year} is already active.");
            }

            // Reopen the year
            $academicYear->update([
                'status' => 'active',
                'closed_at' => null,
            ]);

            // Log the reopening
            Log::warning('Academic year reopened', [
                'school_id' => $schoolId,
                'year' => $year,
                'reopened_by' => $userId,
                'reason' => $reason,
            ]);

            DB::commit();

            return [
                'success' => true,
                'message' => "Academic year {$year} has been reopened.",
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to reopen academic year', [
                'school_id' => $schoolId,
                'year' => $year,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Get closure preview/validation for a year
     *
     * @param int $schoolId
     * @param string $year
     * @return array
     */
    public function getClosurePreview(int $schoolId, string $year): array
    {
        $academicYear = AcademicYear::firstOrNew([
            'school_id' => $schoolId,
            'year' => $year,
        ]);

        $validation = $academicYear->canBeClosed();
        $summary = $academicYear->generateClosureSummary();

        // Check for warnings (non-blocking issues)
        $warnings = $this->getClosureWarnings($schoolId, $year);

        return [
            'can_close' => $validation['can_close'],
            'issues' => $validation['issues'],
            'warnings' => $warnings,
            'summary' => $summary,
            'year' => $year,
            'school_id' => $schoolId,
        ];
    }

    /**
     * Get non-blocking warnings for year closure
     *
     * @param int $schoolId
     * @param string $year
     * @return array
     */
    private function getClosureWarnings(int $schoolId, string $year): array
    {
        $warnings = [];

        // Check for outstanding balances
        $terms = Term::where('school_id', $schoolId)
            ->where('academic_year', $year)
            ->pluck('id');

        $outstandingBalance = DB::table('fees')
            ->whereIn('term_id', $terms)
            ->sum('amount_due');

        if ($outstandingBalance > 0) {
            $warnings[] = "There are outstanding fees totaling " . number_format($outstandingBalance) . " UGX.";
        }

        // Current students with no promotion, repeat or graduation into next year.
        // Promotion rows are saved under the year students move INTO.
        if (is_numeric($year)) {
            $nextYear = (string) ((int) $year + 1);
            $notMoved = DB::table('students')
                ->where('school_id', $schoolId)
                ->where('deactivated', 0)
                ->where('alumni', 0)
                ->whereNotExists(function ($q) use ($nextYear) {
                    $q->select(DB::raw(1))->from('promotions')
                        ->whereColumn('promotions.student_id', 'students.id')
                        ->where('promotions.academic_year', $nextYear);
                })
                ->count();

            if ($notMoved > 0) {
                $warnings[] = "{$notMoved} current student(s) have not been promoted, kept back or graduated for {$nextYear}.";
            }
        }

        return $warnings;
    }

    /**
     * Notify school admins about year closure
     *
     * @param int $schoolId
     * @param string $year
     * @param array $summary
     */
    private function notifyAdmins(int $schoolId, string $year, array $summary): void
    {
        try {
            $admins = User::where('school_id', $schoolId)
                ->where('role', 'admin')
                ->get();

            if ($admins->isEmpty()) {
                Log::warning('No admins found to notify about year closure', [
                    'school_id' => $schoolId,
                    'year' => $year,
                ]);
                return;
            }

            Notification::send($admins, new YearClosureNotification($year, $summary, $schoolId));

        } catch (Exception $e) {
            Log::error('Failed to notify admins about year closure', [
                'school_id' => $schoolId,
                'year' => $year,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Check if modifications are allowed for a given term
     *
     * @param int $termId
     * @return bool
     */
    public function canModifyTerm(int $termId): bool
    {
        $term = Term::find($termId);
        if (!$term) {
            return false;
        }

        return !AcademicYear::isClosed($term->school_id, $term->academic_year);
    }

    /**
     * Validate that operation is allowed (throw exception if year is closed)
     *
     * @param int $schoolId
     * @param string $year
     * @param string $operation
     * @throws Exception
     */
    public function validateYearNotClosed(int $schoolId, string $year, string $operation = 'modify data'): void
    {
        if (AcademicYear::isClosed($schoolId, $year)) {
            throw new Exception(
                "Cannot {$operation} for academic year {$year}. This year has been closed and is read-only."
            );
        }
    }
}
