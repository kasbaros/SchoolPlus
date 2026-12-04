<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\AcademicIntervention;
use Auth;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Log;

class InterventionController extends Controller
{


  public function index(): View
  {
    $school = Auth::user()->school;

    $stats = [
      'total_active' => AcademicIntervention::forSchool($school->id)->active()->count(),
      'overdue' => AcademicIntervention::forSchool($school->id)->overdue()->count(),
      'due_soon' => AcademicIntervention::forSchool($school->id)->dueSoon()->count(),
      'completed_this_month' => AcademicIntervention::forSchool($school->id)
        ->where('status', 'completed')
        ->where('actual_end_date', '>=', now()->startOfMonth())
        ->count(),
    ];

    $recentActivity = AcademicIntervention::forSchool($school->id)
      ->with(['student', 'createdBy', 'assignedTo'])
      ->orderBy('updated_at', 'desc')
      ->take(10)
      ->get();

    $successMetrics = AcademicIntervention::getSuccessMetrics($school->id);

    $staffMembers = $school->users()
      ->whereHas('roles', function ($query) {
        $query->whereIn('name', ['admin', 'staff', 'teacher']);
      })
      ->orderBy('name')
      ->get();

    return view('content.interventions.index', compact(
      'stats',
      'recentActivity',
      'successMetrics',
      'staffMembers'
    ));
  }



  public function show($id): View
  {
    $school = Auth::user()->school;
    $intervention = AcademicIntervention::forSchool($school->id)
      ->with(['student', 'createdBy', 'assignedTo', 'lastReviewedBy', 'progressLogs.loggedBy'])
      ->findOrFail($id);

    $staffMembers = $school->users()
      ->whereHas('roles', function ($query) {
        $query->whereIn('name', ['admin', 'staff', 'teacher']);
      })
      ->orderBy('first_name')
      ->get();

    return view('content.interventions.show', compact('intervention', 'staffMembers'));
  }



  public function getData(Request $request): JsonResponse
  {
    $school = Auth::user()->school;

    $query = AcademicIntervention::forSchool($school->id)
      ->with(['student', 'assignedTo']);

    if ($request->filled('status')) {
      $query->where('status', $request->status);
    }

    if ($request->filled('priority')) {
      $query->where('priority_level', $request->priority);
    }

    if ($request->filled('type')) {
      $query->where('intervention_type', $request->type);
    }

    if ($request->filled('assigned_to')) {
      $query->where('assigned_to', $request->assigned_to);
    }

    if ($request->filled('date_from')) {
      $query->where('start_date', '>=', $request->date_from);
    }

    if ($request->filled('date_to')) {
      $query->where('expected_end_date', '<=', $request->date_to);
    }

    if ($request->filled('search')) {
      $search = $request->search['value'];
      $query->where(function ($q) use ($search) {
        $q->whereHas('student', function ($sq) use ($search) {
          $sq->where('first_name', 'like', "%{$search}%")
            ->orWhere('surname', 'like', "%{$search}%");
        })
          ->orWhere('intervention_type', 'like', "%{$search}%")
          ->orWhere('identified_issues', 'like', "%{$search}%");
      });
    }

    $totalRecords = $query->count();

    if ($request->filled('order')) {
      $orderColumn = $request->columns[$request->order[0]['column']]['data'];
      $orderDirection = $request->order[0]['dir'];

      switch ($orderColumn) {
        case 'student_name':
          $query->join('students', 'academic_interventions.student_id', '=', 'students.id')
            ->orderBy('students.first_name', $orderDirection);
          break;
        case 'created_at':
          $query->orderBy('created_at', $orderDirection);
          break;
        default:
          $query->orderBy($orderColumn, $orderDirection);
      }
    } else {
      $query->orderBy('created_at', 'desc');
    }

    if ($request->filled('start') && $request->filled('length')) {
      $query->skip($request->start)->take($request->length);
    }

    $interventions = $query->get();

    $data = $interventions->map(function ($intervention) {
      return [
        'id' => $intervention->id,
        'student_name' => $intervention->student->first_name . ' ' . $intervention->student->surname,
        'student_id' => $intervention->student->id,
        'intervention_type' => ucwords(str_replace('_', ' ', $intervention->intervention_type)),
        'priority_level' => ucfirst($intervention->priority_level),
        'priority_badge' => $intervention->priority_badge_class,
        'status' => ucfirst($intervention->status),
        'status_badge' => $intervention->status_badge_class,
        'progress_percentage' => $intervention->progress_percentage,
        'assigned_to' => $intervention->assignedTo ?
          $intervention->assignedTo->first_name . ' ' . $intervention->assignedTo->last_name :
          'Unassigned',
        'start_date' => $intervention->start_date->format('M d, Y'),
        'expected_end_date' => $intervention->expected_end_date->format('M d, Y'),
        'days_remaining' => $intervention->days_remaining,
        'is_overdue' => $intervention->is_overdue,
        'is_due_soon' => $intervention->is_due_soon,
        'created_at' => $intervention->created_at->format('M d, Y H:i'),
      ];
    });

    return response()->json([
      'draw' => intval($request->draw),
      'recordsTotal' => $totalRecords,
      'recordsFiltered' => $totalRecords,
      'data' => $data,
    ]);
  }



  public function generateReport(Request $request): JsonResponse
  {
    $validated = $request->validate([
      'date_from' => 'nullable|date',
      'date_to' => 'nullable|date|after_or_equal:date_from',
      'status' => 'nullable|in:planned,active,completed,cancelled,on_hold',
      'priority' => 'nullable|in:low,medium,high,critical',
      'type' => 'nullable|string',
      'assigned_to' => 'nullable|exists:users,id',
    ]);

    try {
      $school = Auth::user()->school;

      $query = AcademicIntervention::forSchool($school->id)
        ->with(['student', 'assignedTo', 'createdBy']);

      foreach ($validated as $key => $value) {
        if ($value !== null) {
          switch ($key) {
            case 'date_from':
              $query->where('start_date', '>=', $value);
              break;
            case 'date_to':
              $query->where('expected_end_date', '<=', $value);
              break;
            case 'status':
              $query->where('status', $value);
              break;
            case 'priority':
              $query->where('priority_level', $value);
              break;
            case 'type':
              $query->where('intervention_type', $value);
              break;
            case 'assigned_to':
              $query->where('assigned_to', $value);
              break;
          }
        }
      }

      $interventions = $query->orderBy('created_at', 'desc')->get();

      $summary = [
        'total_interventions' => $interventions->count(),
        'by_status' => $interventions->groupBy('status')->map->count(),
        'by_priority' => $interventions->groupBy('priority_level')->map->count(),
        'by_type' => $interventions->groupBy('intervention_type')->map->count(),
        'average_progress' => $interventions->average('progress_percentage'),
        'success_rate' => $interventions->where('status', 'completed')
            ->whereIn('success_level', ['successful', 'highly_successful'])
            ->count() / max(1, $interventions->where('status', 'completed')->count()) * 100,
      ];

      return response()->json([
        'success' => true,
        'summary' => $summary,
        'interventions' => $interventions,
        'filters_applied' => array_filter($validated),
      ]);

    } catch (Exception $e) {
      Log::error('Error generating intervention report', [
        'error' => $e->getMessage(),
        'filters' => $validated,
        'user_id' => Auth::id()
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Failed to generate report. Please try again.'
      ], 500);
    }
  }



  public function getAnalytics(Request $request): JsonResponse
  {
    $school = Auth::user()->school;
    $period = $request->get('period', '6months');

    $dateFrom = match ($period) {
      '1month' => now()->subMonth(),
      '3months' => now()->subMonths(3),
      '6months' => now()->subMonths(6),
      '1year' => now()->subYear(),
      default => now()->subMonths(6),
    };

    $interventions = AcademicIntervention::forSchool($school->id)
      ->where('created_at', '>=', $dateFrom)
      ->get();

    $monthlyTrend = $interventions->groupBy(function ($intervention) {
      return $intervention->created_at->format('Y-m');
    })->map->count();

    $typeSuccessRates = $interventions->groupBy('intervention_type')
      ->map(function ($typeInterventions) {
        $completed = $typeInterventions->where('status', 'completed');
        $successful = $completed->whereIn('success_level', ['successful', 'highly_successful']);

        return [
          'total' => $typeInterventions->count(),
          'completed' => $completed->count(),
          'success_rate' => $completed->count() > 0 ?
            ($successful->count() / $completed->count()) * 100 : 0,
        ];
      });

    $completionTimesByPriority = $interventions->where('status', 'completed')
      ->groupBy('priority_level')
      ->map(function ($priorityInterventions) {
        return $priorityInterventions->map(function ($intervention) {
          return $intervention->start_date->diffInDays($intervention->actual_end_date);
        })->average();
      });

    return response()->json([
      'period' => $period,
      'summary' => [
        'total_interventions' => $interventions->count(),
        'active_interventions' => $interventions->whereIn('status', ['planned', 'active'])->count(),
        'completed_interventions' => $interventions->where('status', 'completed')->count(),
        'success_rate' => AcademicIntervention::getSuccessMetrics($school->id, $dateFrom)['success_rate'],
      ],
      'monthly_trend' => $monthlyTrend,
      'type_success_rates' => $typeSuccessRates,
      'completion_times_by_priority' => $completionTimesByPriority,
    ]);
  }
}
