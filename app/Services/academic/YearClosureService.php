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
        $warningChecks = $this->getClosureWarnings($academicYear, $summary);

        return [
            'can_close' => $validation['can_close'],
            'issues' => $validation['issues'],
            'warnings' => collect($warningChecks)->where(1, 'warn')->map(fn ($c) => $c[2] . '. ' . $c[3])->values()->all(),
            // Every check, blocking or not, for the preview page: [key, pass|fail|warn|note, title, detail]
            'checks' => array_merge($validation['checks'] ?? [], $warningChecks),
            'summary' => $summary,
            'year' => $year,
            'school_id' => $schoolId,
        ];
    }

    /**
     * Non-blocking checks for year closure, in the same shape as AcademicYear::canBeClosed()['checks'].
     */
    private function getClosureWarnings(AcademicYear $academicYear, array $summary): array
    {
        $checks = [];

        $outstanding = (float) ($summary['outstanding_balance'] ?? 0);
        if ($outstanding > 0) {
            $checks[] = ['fees', 'warn', number_format($outstanding) . ' UGX in fees is still unpaid',
                'Closing does not clear it: the balances carry on with each student.'];
        } else {
            $checks[] = ['fees', 'pass', 'No unpaid fees for this year', 'Every billed fee is settled.'];
        }

        // Promotion rows are saved under the year students move INTO: the next year that has terms,
        // which is not always year + 1 (a school can skip a year and come back).
        $nextYear = $summary['next_year'] ?? $academicYear->nextYearWithTerms();
        $enrolled = $academicYear->enrolledStudentIds();

        if ($enrolled->isEmpty()) {
            $checks[] = ['moves', 'note', 'No students were billed this year', 'There is no one to promote, keep back or graduate.'];
        } elseif (!$nextYear) {
            $checks[] = ['moves', 'warn', 'Next year is not set up yet',
                'Promotions are saved against next year, so they can only be recorded once its terms exist.'];
        } else {
            $notMoved = DB::table('students')
                ->where('school_id', $academicYear->school_id)
                ->whereIn('id', $enrolled)
                ->where('deactivated', 0)
                ->where('alumni', 0)
                ->whereNotExists(function ($q) use ($nextYear) {
                    $q->select(DB::raw(1))->from('promotions')
                        ->whereColumn('promotions.student_id', 'students.id')
                        ->where('promotions.academic_year', $nextYear);
                })
                ->count();

            if ($notMoved > 0) {
                $checks[] = ['moves', 'warn', number_format($notMoved) . ' ' . ($notMoved === 1 ? 'student has' : 'students have') . " no move into {$nextYear}",
                    "They were here in {$academicYear->year} but have not been promoted, kept back or graduated."];
            } else {
                $checks[] = ['moves', 'pass', "Every student has a move into {$nextYear}", 'Promoted, kept back or graduated.'];
            }
        }

        return $checks;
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
