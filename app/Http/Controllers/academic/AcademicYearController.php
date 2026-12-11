<?php

namespace App\Http\Controllers\academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Term;
use App\Services\academic\YearClosureService;
use Exception;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AcademicYearController extends Controller
{
    private YearClosureService $yearClosureService;

    public function __construct(YearClosureService $yearClosureService)
    {
        $this->yearClosureService = $yearClosureService;
    }

    /**
     * Display list of academic years with their statuses
     */
    public function index(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        $schoolId = Auth::user()->school_id;

        // All of the school's terms in one query; the page draws each year's terms on a calendar strip.
        $allTerms = Term::where('school_id', $schoolId)
            ->orderBy('start_date')
            ->get(['id', 'type', 'academic_year', 'start_date', 'end_date', 'is_current', 'is_provisional']);

        $termsByYear = $allTerms->filter(fn ($term) => filled($term->academic_year))->groupBy('academic_year');
        $years = $termsByYear->keys()->sort()->values();

        // Get academic year records
        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->with('closedBy')
            ->orderBy('year', 'desc')
            ->get()
            ->keyBy('year');

        // Combine with years from terms
        $yearsList = $years->map(function ($year) use ($academicYears, $termsByYear) {
            $academicYear = $academicYears->get($year);
            $terms = $termsByYear->get($year, collect())->values();

            return [
                'year' => $year,
                'status' => $academicYear?->status ?? 'active',
                'closed_at' => $academicYear?->closed_at,
                'closed_by' => $academicYear?->closedBy?->name,
                'closure_summary' => $academicYear?->closure_summary,
                'terms_count' => $terms->count(),
                'terms' => $terms,
                'can_manage' => true, // Add permission check if needed
            ];
        });

        return view('content.academic-years.index', [
            'years' => $yearsList,
            'schoolId' => $schoolId,
            'currentTerm' => $allTerms->firstWhere('is_current', true),
            'unassignedTerms' => $allTerms->filter(fn ($term) => blank($term->academic_year))->count(),
        ]);
    }

    /**
     * Show year closure preview/validation
     */
    public function showClosurePreview(Request $request, string $year): View|Application|Factory|\Illuminate\Contracts\Foundation\Application|RedirectResponse
    {
        $schoolId = Auth::user()->school_id;

        try {
            $preview = $this->yearClosureService->getClosurePreview($schoolId, $year);

            return view('content.academic-years.closure-preview', [
                'year' => $year,
                'preview' => $preview,
                'schoolId' => $schoolId,
            ]);

        } catch (Exception $e) {
            Log::error('Failed to generate closure preview', [
                'school_id' => $schoolId,
                'year' => $year,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors([
                'error' => 'Failed to generate closure preview: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Close an academic year
     */
    public function closeYear(Request $request, string $year): RedirectResponse
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
            'confirm' => 'required|accepted',
        ]);

        $schoolId = Auth::user()->school_id;
        $userId = Auth::id();

        try {
            $result = $this->yearClosureService->closeYear(
                $schoolId,
                $year,
                $userId,
                $request->input('notes')
            );

            return redirect()
                ->route('academic-years.index')
                ->with('success', $result['message'])
                ->with('closure_summary', $result['summary']);

        } catch (Exception $e) {
            Log::error('Failed to close academic year', [
                'school_id' => $schoolId,
                'year' => $year,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors([
                'error' => 'Failed to close academic year: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Reopen a closed academic year
     */
    public function reopenYear(Request $request, string $year): RedirectResponse
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $schoolId = Auth::user()->school_id;
        $userId = Auth::id();

        // Check if user has permission (super admin only)
        if (Auth::user()->role !== 'super_admin' && Auth::user()->role !== 'admin') {
            return redirect()->back()->withErrors([
                'error' => 'Only administrators can reopen closed academic years.'
            ]);
        }

        try {
            $result = $this->yearClosureService->reopenYear(
                $schoolId,
                $year,
                $userId,
                $request->input('reason')
            );

            return redirect()
                ->route('academic-years.index')
                ->with('success', $result['message']);

        } catch (Exception $e) {
            Log::error('Failed to reopen academic year', [
                'school_id' => $schoolId,
                'year' => $year,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors([
                'error' => 'Failed to reopen academic year: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get closure preview as JSON (for AJAX)
     */
    public function getClosurePreviewJson(string $year): JsonResponse
    {
        $schoolId = Auth::user()->school_id;

        try {
            $preview = $this->yearClosureService->getClosurePreview($schoolId, $year);

            return response()->json([
                'success' => true,
                'preview' => $preview,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Show year details and summary
     */
    public function show(string $year): View|Application|Factory|\Illuminate\Contracts\Foundation\Application|RedirectResponse
    {
        $schoolId = Auth::user()->school_id;

        $academicYear = AcademicYear::where('school_id', $schoolId)
            ->where('year', $year)
            ->with('closedBy')
            ->first();

        if (!$academicYear) {
            // Generate summary even if not closed yet
            $tempYear = new AcademicYear(['school_id' => $schoolId, 'year' => $year]);
            $summary = $tempYear->generateClosureSummary();
        } else {
            $summary = $academicYear->closure_summary ?? $academicYear->generateClosureSummary();
        }

        $terms = Term::where('school_id', $schoolId)
            ->where('academic_year', $year)
            ->orderBy('start_date')
            ->get();

        return view('content.academic-years.show', [
            'year' => $year,
            'academicYear' => $academicYear,
            'summary' => $summary,
            'terms' => $terms,
            'schoolId' => $schoolId,
        ]);
    }
}
