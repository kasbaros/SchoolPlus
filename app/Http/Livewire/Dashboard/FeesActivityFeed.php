<?php
//namespace App\Http\Livewire\Dashboard;


namespace App\Http\Livewire\Dashboard;

use App\Models\StudentStatement;
use App\Models\Term;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Component;

class FeesActivityFeed extends Component
{
  public $schoolId;
  public $limit = 5;
  public $refreshInterval = 60;
  public $activities = [];
  public $isLoading = true;
  public $chartData = [];
  public $showChart = false;

  protected $listeners = ['refresh' => 'loadPayments'];

  public function mount($schoolId = null, $limit = 5, $refreshInterval = 60): void
  {
    $this->schoolId = $schoolId ?? (auth()->check() && auth()->user()->school ? auth()->user()->school->id : null);
    $this->limit = min(max((int)$limit, 1), 50);
    $this->refreshInterval = max((int)$refreshInterval, 10);
    $this->loadPayments();
  }

  public function loadPayments(): void
  {
    $this->isLoading = true;

    try {
      if (!$this->schoolId) {
        $this->activities = [];
        $this->chartData = [];
        $this->isLoading = false;
        return;
      }

      $cacheKey = "recent_payments_{$this->schoolId}_{$this->limit}_" . auth()->id();
      $this->activities = Cache::remember($cacheKey, 30, function () {
        return StudentStatement::select([
          'student_statements.id',
          'student_statements.amount',
          'student_statements.reference',
          'student_statements.narration',
          'student_statements.transaction_date',
          'student_statements.created_at',
          'student_statements.student_id',
          'students.first_name',
          'students.surname',
          'classes.name as class_name',
        ])
          ->join('students', 'student_statements.student_id', '=', 'students.id')
          ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
          ->where('student_statements.transaction_type', 'credit')
          ->where('student_statements.school_id', $this->schoolId)
          ->orderBy('student_statements.created_at', 'desc')
          ->limit($this->limit)
          ->get()
          ->map(function ($payment) {
            return [
              'id' => $payment->id,
              'student_id' => $payment->student_id,
              'student_name' => "{$payment->first_name} {$payment->surname}",
              'class' => $payment->class_name ?? 'Unknown Class',
              'amount' => $payment->amount,
              'reference' => $payment->reference,
              'narration' => $payment->narration,
              'date' => $payment->transaction_date->format('Y-m-d'),
              'timestamp' => $payment->created_at,
              'time_ago' => $payment->created_at->diffForHumans(),
            ];
          });
      });

      $this->chartData = $this->generateChartData();
    } catch (Exception $e) {
      Log::error("Error fetching recent payments in FeesActivityFeed: " . $e->getMessage(), [
        'school_id' => $this->schoolId,
        'limit' => $this->limit,
        'user_id' => auth()->id(),
        'trace' => $e->getTraceAsString(),
      ]);
      $this->activities = [];
      $this->chartData = [];
    }

    $this->isLoading = false;
  }

  protected function generateChartData(): array
  {
    $payments = StudentStatement::where('school_id', $this->schoolId)
      ->where('transaction_type', 'credit')
      ->where('transaction_date', '>=', now()->subDays(30))
      ->get()
      ->groupBy(fn($payment) => $payment->transaction_date->format('Y-m-d'))
      ->map(fn($group) => [
        'date' => $group->first()->transaction_date->format('Y-m-d'),
        'total' => $group->sum('amount'),
      ])
      ->sortBy('date')
      ->values();

    return [
      'type' => 'line',
      'config' => [
        'tooltip' => ['trigger' => 'axis'],
        'xAxis' => [
          'type' => 'category',
          'data' => $payments->pluck('date')->toArray(),
        ],
        'yAxis' => [
          'type' => 'value',
          'name' => 'Amount (UGX)',
          'axisLabel' => [
            'formatter' => '{value}',
          ],
        ],
        'series' => [
          [
            'name' => 'Payments',
            'type' => 'line',
            'data' => $payments->pluck('total')->toArray(),
            'itemStyle' => ['color' => '#36a2eb'],
            'lineStyle' => ['width' => 2],
            'areaStyle' => ['opacity' => 0.2],
          ],
        ],
      ],
    ];
  }

  public function render(): Factory|\Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|View|Application
  {
    return view('content.livewire.dashboard.fees-activity-feed', [
      'terms' => Term::all(),
    ]);
  }

  public function updateLimit($newLimit): void
  {
    $this->limit = min(max((int)$newLimit, 1), 50);
    $this->loadPayments();
  }

  public function updateRefreshInterval($newInterval): void
  {
    $this->refreshInterval = max((int)$newInterval, 10);
  }

  public function generateReport($studentId = null): RedirectResponse
  {
    $filters = ['date_range' => ['start' => now()->subDays(30)->format('Y-m-d'), 'end' => now()->format('Y-m-d')]];
    if ($studentId) {
      $filters['student_id'] = $studentId;
    }
    return redirect()->route('reports.generate', ['type' => 'fee-collection'] + $filters);
  }

  public function formatCurrency($amount): string
  {
    return number_format($amount, 0, '.', ',') . ' UGX';
  }

  public function poll(): void
  {
    $this->loadPayments();
  }

  public function manualRefresh(): void
  {
    Cache::forget("recent_payments_{$this->schoolId}_{$this->limit}_" . auth()->id());
    $this->loadPayments();
  }
}
