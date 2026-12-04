<?php

namespace App\Services\monitoring;

use App\Models\Attendance;
use App\Models\Demotion;
use App\Models\Grade;
use App\Models\Invitation;
use App\Models\Promotion;
use App\Models\Report;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentContact;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UsageAnalyticsService
{
  /**
   * Get all usage analytics metrics
   */
  public function getAllMetrics(): array
  {
    return Cache::remember('monitoring.usage_analytics', config('monitoring.cache_duration'), function () {
      return [
        'school_activity' => $this->getSchoolActivityMetrics(),
        'user_engagement' => $this->getUserEngagementMetrics(),
        'feature_adoption' => $this->getFeatureAdoptionMetrics(),
        'academic_activity' => $this->getAcademicActivityMetrics(),
        'data_entry_patterns' => $this->getDataEntryPatterns(),
      ];
    });
  }

  /**
   * School Activity Metrics
   */
  public function getSchoolActivityMetrics(): array
  {
    return [
      'most_active' => [
        'by_students' => School::withCount('students')
          ->where('is_active', 1)
          ->orderByDesc('students_count')
          ->limit(10)
          ->get(['id', 'name', 'students_count']),

        'by_teachers' => DB::table('teachers')
          ->join('schools', 'teachers.school_id', '=', 'schools.id')
          ->where('schools.is_active', 1)
          ->select('schools.id', 'schools.name', DB::raw('COUNT(teachers.id) as teachers_count'))
          ->groupBy('schools.id', 'schools.name')
          ->orderByDesc('teachers_count')
          ->limit(10)
          ->get(),

        'by_transactions' => DB::table('fees')
          ->join('schools', 'fees.school_id', '=', 'schools.id')
          ->select('schools.id', 'schools.name', DB::raw('COUNT(*) as transaction_count'))
          ->groupBy('schools.id', 'schools.name')
          ->orderByDesc('transaction_count')
          ->limit(10)
          ->get(),

        // Grading scales table not implemented yet
        'by_grades' => collect([]),
      ],

      'least_active' => [
        'no_logins_7d' => $this->getInactiveSchools(7),
        'no_logins_14d' => $this->getInactiveSchools(14),
        'no_logins_30d' => $this->getInactiveSchools(30),
        'zero_activity_this_term' => $this->getSchoolsWithNoActivity(),
      ],

      'growth_patterns' => [
        'adding_most_students' => DB::table('students')
          ->join('schools', 'students.school_id', '=', 'schools.id')
          ->where('students.created_at', '>=', now()->startOfMonth())
          ->select('schools.id', 'schools.name', DB::raw('COUNT(*) as new_students'))
          ->groupBy('schools.id', 'schools.name')
          ->orderByDesc('new_students')
          ->limit(10)
          ->get(),
      ],
    ];
  }

  /**
   * Helper: Get inactive schools
   */
  private function getInactiveSchools(int $days): array
  {
    return School::whereDoesntHave('users', function ($query) use ($days) {
      $query->where('last_active_at', '>=', now()->subDays($days));
    })
      ->where('is_active', 1)
      ->select('id', 'name', 'created_at')
      ->limit(20)
      ->get()
      ->toArray();
  }

  /**
   * Helper: Get schools with no activity this term
   */
  private function getSchoolsWithNoActivity(): int
  {
    // Schools with no user logins this month
    $activeSchoolIds = DB::table('users')
      ->where('last_active_at', '>=', now()->startOfMonth())
      ->whereNotNull('school_id')
      ->distinct()
      ->pluck('school_id');

    return School::where('is_active', 1)
      ->whereNotIn('id', $activeSchoolIds)
      ->count();
  }

  /**
   * User Engagement Metrics
   */
  public function getUserEngagementMetrics(): array
  {
    return [
      'login_patterns' => [
        'logins_today' => $this->getLoginCount('today'),
        'logins_this_week' => $this->getLoginCount('week'),
        'logins_this_month' => $this->getLoginCount('month'),
        'unique_users_today' => $this->getUniqueActiveUsers('today'),
        'unique_users_week' => $this->getUniqueActiveUsers('week'),
        'unique_users_month' => $this->getUniqueActiveUsers('month'),
      ],

      'activity_by_role' => [
        'most_active_teachers' => $this->getMostActiveTeachers(),
        'most_active_admins' => $this->getMostActiveAdmins(),
      ],

      'retention' => [
        'active_this_week' => User::where('last_active_at', '>=', now()->startOfWeek())->count(),
        'active_last_week' => User::whereBetween('last_active_at', [
          now()->subWeek()->startOfWeek(),
          now()->subWeek()->endOfWeek()
        ])->count(),
        'churned_users' => User::where('last_active_at', '<', now()->subDays(30))
          ->where('status', 'active')
          ->count(),
      ],
    ];
  }

  /**
   * Helper: Get login count
   */
  private function getLoginCount(string $period): int
  {
    $date = match ($period) {
      'today' => today(),
      'week' => now()->startOfWeek(),
      'month' => now()->startOfMonth(),
      default => today(),
    };

    return User::where('last_active_at', '>=', $date)->sum('login_count');
  }

  /**
   * Helper: Get unique active users
   */
  private function getUniqueActiveUsers(string $period): int
  {
    $date = match ($period) {
      'today' => today(),
      'week' => now()->startOfWeek(),
      'month' => now()->startOfMonth(),
      default => today(),
    };

    return User::where('last_active_at', '>=', $date)->count();
  }

  /**
   * Helper: Get most active teachers
   */
  private function getMostActiveTeachers(): array
  {
    return DB::table('users')
      ->join('teachers', 'users.teacher_id', '=', 'teachers.id')
      ->select('users.name', 'users.email', DB::raw('SUM(users.login_count) as total_logins'))
      ->where('users.is_teacher', 1)
      ->where('users.last_active_at', '>=', now()->subDays(30))
      ->groupBy('users.id', 'users.name', 'users.email')
      ->orderByDesc('total_logins')
      ->limit(10)
      ->get()
      ->toArray();
  }

  /**
   * Helper: Get most active admins
   */
  private function getMostActiveAdmins(): array
  {
    return User::where('role', '!=', 'teacher')
      ->where('last_active_at', '>=', now()->subDays(30))
      ->select('name', 'email', 'role', 'login_count')
      ->orderByDesc('login_count')
      ->limit(10)
      ->get()
      ->toArray();
  }

  /**
   * Feature Adoption Metrics
   */
  public function getFeatureAdoptionMetrics(): array
  {
    $totalSchools = School::where('is_active', 1)->count();

    return [
      'reports' => [
        'total_generated' => Report::count(),
        'by_type' => Report::select('type', DB::raw('COUNT(*) as count'))
          ->groupBy('type')
          ->orderByDesc('count')
          ->get(),
        'generated_today' => Report::whereDate('created_at', today())->count(),
        'generated_this_week' => Report::where('created_at', '>=', now()->startOfWeek())->count(),
        'failed_count' => Report::where('status', 'failed')->count(),
      ],

      'invitations' => [
        'sent' => Invitation::count(),
        'accepted' => Invitation::whereNotNull('accepted_at')->count(),
        'pending' => Invitation::whereNull('accepted_at')
          ->where('expires_at', '>', now())
          ->count(),
        'expired' => Invitation::whereNull('accepted_at')
          ->where('expires_at', '<=', now())
          ->count(),
        'acceptance_rate' => $this->calculateAcceptanceRate(),
      ],

      'feature_utilization' => [
        'interventions' => [
          'schools_using' => DB::table('academic_interventions')
            ->distinct('school_id')
            ->count('school_id'),
          'adoption_rate' => $totalSchools > 0
            ? round((DB::table('academic_interventions')->distinct('school_id')->count('school_id') / $totalSchools) * 100, 2)
            : 0,
        ],
        'attendance_plans' => [
          'schools_using' => DB::table('attendance_plans')
            ->distinct('school_id')
            ->count('school_id'),
          'adoption_rate' => $totalSchools > 0
            ? round((DB::table('attendance_plans')->distinct('school_id')->count('school_id') / $totalSchools) * 100, 2)
            : 0,
        ],
        'payment_plans' => [
          'schools_using' => DB::table('payment_plans')
            ->distinct('school_id')
            ->count('school_id'),
          'adoption_rate' => $totalSchools > 0
            ? round((DB::table('payment_plans')->distinct('school_id')->count('school_id') / $totalSchools) * 100, 2)
            : 0,
        ],
        'departments' => [
          'schools_using' => DB::table('departments')
            ->distinct('school_id')
            ->count('school_id'),
          'adoption_rate' => $totalSchools > 0
            ? round((DB::table('departments')->distinct('school_id')->count('school_id') / $totalSchools) * 100, 2)
            : 0,
        ],
        'communications' => [
          'schools_using' => DB::table('student_contacts')
            ->distinct('school_id')
            ->count('school_id'),
          'adoption_rate' => $totalSchools > 0
            ? round((DB::table('student_contacts')->distinct('school_id')->count('school_id') / $totalSchools) * 100, 2)
            : 0,
        ],
      ],

      'communications' => [
        'total_sent' => StudentContact::count(),
        'by_channel' => StudentContact::select('contact_type', DB::raw('COUNT(*) as count'))
          ->groupBy('contact_type')
          ->get(),
        'success_rate' => $this->calculateCommunicationSuccessRate(),
        'sent_this_week' => StudentContact::where('created_at', '>=', now()->startOfWeek())->count(),
      ],
    ];
  }

  /**
   * Helper: Calculate invitation acceptance rate
   */
  private function calculateAcceptanceRate(): float
  {
    $total = Invitation::count();
    $accepted = Invitation::whereNotNull('accepted_at')->count();

    return $total > 0 ? round(($accepted / $total) * 100, 2) : 0;
  }

  /**
   * Helper: Calculate communication success rate
   */
  private function calculateCommunicationSuccessRate(): float
  {
    $total = StudentContact::count();
    $successful = StudentContact::whereIn('status', ['sent', 'delivered', 'read'])->count();

    return $total > 0 ? round(($successful / $total) * 100, 2) : 0;
  }

  /**
   * Academic Activity Metrics
   */
  public function getAcademicActivityMetrics(): array
  {
    // Safely get grading metrics (grading-scales table may not exist)
    $gradingMetrics = $this->getGradingMetricsSafe();

    return [
      'grading' => $gradingMetrics,

      'attendance' => [
        'marked_today' => Attendance::whereDate('date', today())->count(),
        'marked_this_week' => Attendance::whereBetween('date', [
          now()->startOfWeek(),
          now()->endOfWeek()
        ])->count(),
        'by_status' => Attendance::select('status', DB::raw('COUNT(*) as count'))
          ->whereDate('date', '>=', now()->startOfWeek())
          ->groupBy('status')
          ->get(),
      ],

      'student_lifecycle' => [
        'promotions_this_year' => Promotion::whereYear('created_at', now()->year)->count(),
        'demotions_this_year' => Demotion::whereYear('created_at', now()->year)->count(),
        'new_enrollments_this_term' => Student::where('new_continuing', 'new')
          ->where('created_at', '>=', now()->startOfMonth())
          ->count(),
        'deactivations' => [
          'total' => Student::where('deactivated', 1)->count(),
          'by_reason' => Student::where('deactivated', 1)
            ->whereNotNull('deactivation_reason')
            ->select('deactivation_reason', DB::raw('COUNT(*) as count'))
            ->groupBy('deactivation_reason')
            ->orderByDesc('count')
            ->limit(5)
            ->get(),
        ],
      ],
    ];
  }

  /**
   * Data Entry Patterns
   */
  public function getDataEntryPatterns(): array
  {
    return [
      'bulk_operations' => [
        'largest_student_addition' => DB::table('students')
          ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
          ->where('created_at', '>=', now()->subMonths(3))
          ->groupBy('date')
          ->orderByDesc('count')
          ->first(),

        // Grading scales table not implemented yet
        'largest_grade_batch' => null,
      ],

      'data_completeness' => [
        'students_missing_contact' => Student::whereNull('parent_guardian_contact')->count(),
        'students_missing_dob' => Student::whereNull('date_of_birth')->count(),
        'teachers_without_photos' => DB::table('teachers')
          ->whereNull('profile_photo')
          ->count(),
      ],
    ];
  }

  /**
   * Safely get grading metrics (grading-scales table may not exist)
   */
  private function getGradingMetricsSafe(): array
  {
    try {
      return [
        'entered_today' => Grade::whereDate('created_at', today())->count(),
        'entered_this_week' => Grade::where('created_at', '>=', now()->startOfWeek())->count(),
        'pending_verification' => Grade::where('is_published', 0)->count(),
        'by_assessment_type' => Grade::select('assessment_type', DB::raw('COUNT(*) as count'))
          ->groupBy('assessment_type')
          ->orderByDesc('count')
          ->get(),
      ];
    } catch (\Exception $e) {
      // Table doesn't exist or other error - return empty metrics
      return [
        'entered_today' => 0,
        'entered_this_week' => 0,
        'pending_verification' => 0,
        'by_assessment_type' => collect([]),
        'note' => 'Grading table not available',
      ];
    }
  }
}
