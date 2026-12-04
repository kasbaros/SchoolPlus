<?php

namespace App\Http\Traits;

use App\Models\AcademicYear;
use App\Models\Term;
use Exception;
use Illuminate\Http\RedirectResponse;

trait ChecksYearClosure
{
    /**
     * Check if a year is closed and prevent modification
     *
     * @param int $schoolId
     * @param string $year
     * @param string $operation
     * @throws Exception
     */
    protected function ensureYearNotClosed(int $schoolId, string $year, string $operation = 'modify this data'): void
    {
        if (AcademicYear::isClosed($schoolId, $year)) {
            throw new Exception(
                "Cannot {$operation}. Academic year {$year} has been closed and is read-only."
            );
        }
    }

    /**
     * Check if a term's academic year is closed
     *
     * @param int $termId
     * @param string $operation
     * @throws Exception
     */
    protected function ensureTermYearNotClosed(int $termId, string $operation = 'modify this data'): void
    {
        $term = Term::find($termId);
        if (!$term) {
            throw new Exception("Term not found.");
        }

        $this->ensureYearNotClosed($term->school_id, $term->academic_year, $operation);
    }

    /**
     * Check if year is closed and return redirect response with error
     *
     * @param int $schoolId
     * @param string $year
     * @param string $operation
     * @return RedirectResponse|null Returns redirect if closed, null if open
     */
    protected function redirectIfYearClosed(int $schoolId, string $year, string $operation = 'modify this data'): ?RedirectResponse
    {
        if (AcademicYear::isClosed($schoolId, $year)) {
            return redirect()->back()->withErrors([
                'year_closed' => "Cannot {$operation}. Academic year {$year} has been closed and is read-only."
            ]);
        }

        return null;
    }

    /**
     * Check if term's year is closed and return redirect response with error
     *
     * @param int $termId
     * @param string $operation
     * @return RedirectResponse|null Returns redirect if closed, null if open
     */
    protected function redirectIfTermYearClosed(int $termId, string $operation = 'modify this data'): ?RedirectResponse
    {
        $term = Term::find($termId);
        if (!$term) {
            return redirect()->back()->withErrors(['error' => 'Term not found.']);
        }

        return $this->redirectIfYearClosed($term->school_id, $term->academic_year, $operation);
    }
}
