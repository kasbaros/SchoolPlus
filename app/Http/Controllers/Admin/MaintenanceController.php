<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\jobs\JobMonitoringService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class MaintenanceController extends Controller
{
  public function __construct(private readonly JobMonitoringService $jobMonitor)
  {
  }

  public function termJobs(): Factory|\Illuminate\Foundation\Application|View|Application
  {
    $jobs = DB::table('jobs')
      ->select(['id', 'queue', 'payload', 'attempts', 'created_at', 'available_at'])
      ->where(function ($query) {
        $query->where('payload', 'like', '%UpdateTermStatusJob%')
          ->orWhere('payload', 'like', '%UpdateStudentTermDetailsJob%')
          ->orWhere('payload', 'like', '%SyncUserRolesJob%');
      })
      ->orderBy('created_at')
      ->get();

    $formattedJobs = $jobs->map(function ($job) {
      $jobData = json_decode($job->payload, true);
      $jobClass = $jobData['displayName'] ?? 'Unknown Job';

      return [
        'id' => $job->id,
        'type' => $jobClass,
        'queue' => $job->queue,
        'attempts' => $job->attempts,
        'age' => Carbon::parse($job->created_at)->diffForHumans(),
        'created_at' => Carbon::parse($job->created_at)->toDateTimeString(),
        'available_at' => Carbon::parse($job->available_at)->toDateTimeString(),
      ];
    });

    return view('content.admin.term-jobs', [
      'jobs' => $formattedJobs,
      'totalJobs' => $jobs->count(),
      'oldestJob' => $jobs->min('created_at') ? Carbon::parse($jobs->min('created_at'))->diffForHumans() : 'N/A',
    ]);
  }

  public function clearStaleJobs(Request $request): RedirectResponse
  {
    $olderThan = $request->input('older_than', 60);

    $cutoffTime = Carbon::now()->subMinutes($olderThan)->getTimestamp();

    $count = DB::table('jobs')
      ->where('created_at', '<', $cutoffTime)
      ->where(function ($query) {
        $query->where('payload', 'like', '%UpdateTermStatusJob%')
          ->orWhere('payload', 'like', '%UpdateStudentTermDetailsJob%')
          ->orWhere('payload', 'like', '%SyncUserRolesJob%');
      })
      ->delete();

    return redirect()->route('admin.maintenance.term-jobs')
      ->with('success', "Cleared {$count} stale term update jobs older than {$olderThan} minutes.");
  }


  public function runTermUpdate(Request $request): RedirectResponse
  {
    $options = [
      '--school-id' => $request->input('school_id', 'all'),
      '--dry-run' => $request->has('dry_run'),
      '--detailed' => $request->has('detailed'),
      '--ignore-pending' => $request->has('ignore_pending'),
      '--auto-cleanup' => 60,
    ];

    try {
      $exitCode = Artisan::call('term:update-chain', $options);
      if ($exitCode !== 0) {
        return redirect()->route('admin.maintenance.term-jobs')
          ->with('error', 'Term update chain failed. Check logs for details.');
      }
    } catch (Exception $e) {
      Log::error('RunTermUpdateChain execution failed', ['error' => $e->getMessage()]);
      return redirect()->route('admin.maintenance.term-jobs')
        ->with('error', 'Term update chain failed: ' . $e->getMessage());
    }

    return redirect()->route('admin.maintenance.term-jobs')
      ->with('success', 'Term update chain dispatched successfully!');
  }

}
