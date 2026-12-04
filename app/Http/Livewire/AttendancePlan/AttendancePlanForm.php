<?php

namespace App\Http\Livewire\AttendancePlan;

use App\Models\AttendancePlan;
use App\Models\Student;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AttendancePlanForm extends Component
{
  // Search
  public $searchTerm = '';
  public $selectedStudentId = null;
  public $showDropdown = false;

  // Student info
  public $selectedStudent = null;

  // Form fields
  public $plan_type = '';
  public $target_attendance_rate = '';
  public $start_date;
  public $end_date = '';
  public $review_frequency = 'weekly';
  public $next_review_date = '';
  public $issues_identified = '';
  public $root_causes = '';
  public $barriers_to_attendance = '';
  public $strategies = '';
  public $support_required = '';
  public $responsible_staff = [];
  public $parent_involvement = 'none';
  public $success_criteria = '';
  public $weekly_goal = '';
  public $monthly_goal = '';
  public $improvement_timeline = '1_month';

  protected $rules = [
    'selectedStudentId' => 'required|exists:students,id',
    'plan_type' => 'required|in:improvement,monitoring,intervention,reintegration,early_warning',
    'target_attendance_rate' => 'required|numeric|min:0|max:100',
    'start_date' => 'required|date',
    'end_date' => 'nullable|date|after:start_date',
    'review_frequency' => 'required|in:daily,weekly,biweekly,monthly',
    'issues_identified' => 'required|string|max:2000',
  ];

  public function mount($studentId = null)
  {
    $this->start_date = now()->toDateString();

    if ($studentId) {
      $this->selectedStudentId = $studentId;
      $this->loadStudent($studentId);
    }
  }

  private function loadStudent($studentId)
  {
    $school = Auth::user()->school;

    $this->selectedStudent = Student::where('school_id', $school->id)
      ->with('class')
      ->find($studentId);

    if ($this->selectedStudent) {
      // Calculate current attendance rate
      $attendanceRate = $this->selectedStudent->current_attendance_rate ?? 0;

      // Suggest target (current rate + 10%, max 100%)
      $suggestedTarget = min(100, max($attendanceRate + 10, 85));
      $this->target_attendance_rate = round($suggestedTarget, 1);
    }
  }

  public function updatedSearchTerm()
  {
    $this->showDropdown = strlen($this->searchTerm) >= 2;
  }

  public function selectStudent($studentId)
  {
    $this->selectedStudentId = $studentId;
    $this->loadStudent($studentId);
    $this->showDropdown = false;
    $this->searchTerm = '';
  }

  public function clearStudent()
  {
    $this->selectedStudentId = null;
    $this->selectedStudent = null;
    $this->searchTerm = '';
    $this->target_attendance_rate = '';
  }

  public function getSearchResultsProperty()
  {
    if (strlen($this->searchTerm) < 2) {
      return collect();
    }

    $school = Auth::user()->school;

    return Student::where('school_id', $school->id)
      ->where(function ($q) {
        $q->where('first_name', 'like', "%{$this->searchTerm}%")
          ->orWhere('surname', 'like', "%{$this->searchTerm}%")
          ->orWhere('student_code', 'like', "%{$this->searchTerm}%")
          ->orWhere('legacy_code', 'like', "%{$this->searchTerm}%");
      })
      ->with(['class'])
      ->orderBy('first_name')
      ->limit(10)
      ->get();
  }

  public function submit()
  {
    $this->validate();

    try {
      $school = Auth::user()->school;

      // Parse arrays
      $strategies = $this->strategies ?
        array_map('trim', explode(',', $this->strategies)) : null;
      $support = $this->support_required ?
        array_map('trim', explode(',', $this->support_required)) : null;
      $barriers = $this->barriers_to_attendance ?
        array_map('trim', explode(',', $this->barriers_to_attendance)) : null;

      $planData = [
        'school_id' => $school->id,
        'student_id' => $this->selectedStudentId,
        'plan_type' => $this->plan_type,
        'current_attendance_rate' => $this->selectedStudent->current_attendance_rate ?? 0,
        'target_attendance_rate' => $this->target_attendance_rate,
        'issues_identified' => $this->issues_identified,
        'root_causes' => $this->root_causes,
        'barriers_to_attendance' => $barriers,
        'strategies' => $strategies,
        'support_required' => $support,
        'responsible_staff' => $this->responsible_staff,
        'parent_involvement' => $this->parent_involvement,
        'success_criteria' => $this->success_criteria,
        'weekly_goal' => $this->weekly_goal,
        'monthly_goal' => $this->monthly_goal,
        'improvement_timeline' => $this->improvement_timeline,
        'review_frequency' => $this->review_frequency,
        'next_review_date' => $this->next_review_date,
        'start_date' => $this->start_date,
        'end_date' => $this->end_date,
        'status' => 'active',
        'created_by' => Auth::id(),
      ];

      $plan = AttendancePlan::create($planData);

      session()->flash('success', 'Attendance plan created successfully!');
      return redirect()->route('attendance.plans.show', $plan->id);

    } catch (Exception $e) {
      session()->flash('error', 'Failed to create plan: ' . $e->getMessage());
    }
  }

  public function render()
  {
    $staffMembers = Auth::user()->school->users()
      ->whereHas('roles', function ($query) {
        $query->whereIn('name', ['admin', 'staff', 'teacher']);
      })
      ->orderBy('name')
      ->get();

    return view('livewire.attendancePlan.attendance-plan-form', [
      'staffMembers' => $staffMembers,
    ]);
  }
}
