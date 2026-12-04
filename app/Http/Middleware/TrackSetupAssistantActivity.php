<?php

namespace App\Http\Middleware;

use App\Console\Commands\SetupAssistantManager;
use App\Models\Classes;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\SetupProgress;
use App\Models\Student;
use App\Models\Term;
use Carbon\Carbon;
use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TrackSetupAssistantActivity
{


  public function handle(Request $request, Closure $next)
  {
    $response = $next($request);

    if (Auth::check() && Auth::user()->hasRole('setup_assistant')) {
      $user = Auth::user();
      $school = School::find($user->school_id);

      if ($school) {
        $setupProgress = SetupProgress::where('school_id', $school->id)
          ->where('setup_assistant_id', $user->id)
          ->whereNull('completed_at')
          ->first();

        if ($setupProgress) {
          $setupProgress->update([
            'last_activity' => Carbon::now()
          ]);

          $this->checkForTaskCompletion($request, $setupProgress, $school);
        }
      }
    }

    return $response;
  }



  private function checkForTaskCompletion(Request $request, SetupProgress $setupProgress, School $school): void
  {
    $routeName = $request->route() ? $request->route()->getName() : null;
    $method = $request->method();

    $taskRoutes = [
      'students' => ['students.import', 'students.upload'],
      'classes' => ['classes.store', 'classes.create'],
      'terms' => ['terms.store', 'terms.create'],
      'fees' => ['fees.store', 'fees.structures'],
    ];

    foreach ($taskRoutes as $task => $routes) {
      if (!$setupProgress->{$this->getTaskField($task)} && in_array($routeName, $routes) && $method === 'POST') {
        $count = $this->getTaskCount($task, $school);
        if ($count >= $this->getTaskThreshold($task)) {
          $this->markTaskComplete($school, $task);
        }
      }
    }
  }



  private function getTaskField(string $task): string
  {
    return [
      'students' => 'students_uploaded',
      'classes' => 'classes_created',
      'terms' => 'terms_setup',
      'fees' => 'fees_structure_setup',
    ][$task];
  }



  private function getTaskCount(string $task, School $school): int
  {
    $model = [
      'students' => Student::class,
      'classes' => Classes::class,
      'terms' => Term::class,
      'fees' => FeesStructure::class,
    ][$task];

    return $model::where('school_id', $school->id)->count();
  }



  private function getTaskThreshold(string $task): int
  {
    return config("setup_assistant.thresholds.{$task}", 1);
  }



  private function markTaskComplete(School $school, string $task): void
  {
    try {
      $result = SetupAssistantManager::markTaskComplete($school, $task);
      if ($result) {
        Log::info("Setup task marked as complete", [
          'school_id' => $school->id,
          'task' => $task
        ]);
      }
    } catch (Exception $e) {
      Log::error("Failed to mark setup task as complete", [
        'school_id' => $school->id,
        'task' => $task,
        'error' => $e->getMessage()
      ]);
    }
  }
}
