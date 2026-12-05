<?php

namespace App\Http\Controllers\others;

use App\Exports\ReonboardingRosterExport;
use App\Http\Controllers\Controller;
use App\Services\term\ReonboardingImportService;
use App\Services\term\ReonboardingRosterService;
use App\Services\term\ReonboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * The in-app side of re-onboarding a school that stopped using the system for
 * a whole term or more: download the class list, upload it back filled in,
 * check the preview, apply it. Same services as the school:reonboard-* commands.
 */
class ReonboardingController extends Controller
{
  /** Session key holding the uploaded file's path, per school. */
  private function uploadKey(int $schoolId): string
  {
    return "reonboarding_upload_{$schoolId}";
  }

  public function show(Request $request, ReonboardingService $reonboarding, ReonboardingImportService $import)
  {
    $school = auth()->user()->school;
    $check = $reonboarding->check($school);

    $plan = null;
    $upload = $request->session()->get($this->uploadKey($school->id));
    if ($check && $upload && is_file($upload['path'] ?? '')) {
      try {
        $plan = $import->read($school, $upload['path']);
      } catch (Throwable $e) {
        Log::warning('Re-onboarding preview failed', ['school' => $school->id, 'error' => $e->getMessage()]);
        $request->session()->forget($this->uploadKey($school->id));
        $upload = null;
        session()->now('error', 'That file could not be read. Upload the class list SchoolPlus generated, saved as .xlsx.');
      }
    } elseif ($upload) {
      $request->session()->forget($this->uploadKey($school->id));
      $upload = null;
    }

    return view('content.terms.reonboarding', [
      'school' => $school,
      'check' => $check,
      'message' => $check ? $reonboarding->message($check) : null,
      'lastLabel' => $check ? $check['last_term']->type . ' ' . $reonboarding->yearOf($check['last_term']) : null,
      'resumeLabel' => $check && $check['resume_term']
        ? $check['resume_term']->type . ' ' . $reonboarding->yearOf($check['resume_term'])
        : null,
      'plan' => $plan,
      'upload' => $upload,
    ]);
  }

  public function roster(ReonboardingRosterService $roster): BinaryFileResponse|RedirectResponse
  {
    $school = auth()->user()->school;
    $data = $roster->build($school);
    if (!$data['check']) {
      return redirect()->route('terms.reonboarding.show')->with('info', 'This school does not need re-onboarding.');
    }

    $name = Str::slug($school->name) . '-class-list-' . now()->format('Ymd-His') . '.xlsx';
    $path = (new ReonboardingRosterExport($data))->save(storage_path("app/reonboarding/{$name}"));

    return response()->download($path, Str::slug($school->name) . '-class-list.xlsx');
  }

  public function preview(Request $request, ReonboardingService $reonboarding): RedirectResponse
  {
    $school = auth()->user()->school;
    if (!$reonboarding->check($school)) {
      return redirect()->route('terms.reonboarding.show')->with('info', 'This school does not need re-onboarding.');
    }

    $request->validate([
      'class_list' => ['required', 'file', 'max:10240', 'mimes:xlsx'],
    ], [
      'class_list.required' => 'Choose the filled-in class list to upload.',
      'class_list.mimes' => 'The class list must be the .xlsx file SchoolPlus generated.',
      'class_list.max' => 'The file is larger than 10 MB. Upload the class list SchoolPlus generated.',
    ]);

    $file = $request->file('class_list');
    $stored = $file->storeAs(
      'reonboarding/uploads',
      $school->id . '-' . now()->format('Ymd-His') . '-' . Str::random(6) . '.xlsx',
    );

    $request->session()->put($this->uploadKey($school->id), [
      'path' => storage_path('app/' . $stored),
      'name' => $file->getClientOriginalName(),
      'at' => now()->toDateTimeString(),
    ]);

    return redirect()->to(route('terms.reonboarding.show') . '#preview');
  }

  public function discard(Request $request): RedirectResponse
  {
    $request->session()->forget($this->uploadKey(auth()->user()->school->id));
    return redirect()->route('terms.reonboarding.show');
  }

  public function apply(Request $request, ReonboardingImportService $import): RedirectResponse
  {
    $user = auth()->user();
    $school = $user->school;
    $upload = $request->session()->get($this->uploadKey($school->id));
    if (!$upload || !is_file($upload['path'] ?? '')) {
      return redirect()->route('terms.reonboarding.show')->with('error', 'Upload the class list again before applying it.');
    }

    try {
      // Read again: the file and the school's terms are checked at the moment of applying.
      $plan = $import->read($school, $upload['path']);
      if ($plan['errors']) {
        return redirect()->to(route('terms.reonboarding.show') . '#preview')
          ->with('error', 'The class list has errors. Fix them in the file and upload it again.');
      }
      $result = $import->apply($plan, $user);
    } catch (Throwable $e) {
      Log::error('Re-onboarding apply failed', ['school' => $school->id, 'user' => $user->id, 'error' => $e->getMessage()]);
      return redirect()->to(route('terms.reonboarding.show') . '#preview')
        ->with('error', 'Nothing was changed. ' . $e->getMessage());
    }

    $request->session()->forget($this->uploadKey($school->id));
    Log::info('School re-onboarded', ['school' => $school->id, 'user' => $user->id, 'term' => $result['term']->id]
      + array_intersect_key($result, array_flip(['moved', 'deactivated', 'added', 'billed'])));

    return redirect()->route('terms.index')->with('success',
      "{$school->name} is back in {$result['term']->type} {$result['term']->academic_year}: "
      . number_format($result['billed']) . ' students billed, '
      . number_format($result['moved']) . ' moved to new classes, '
      . number_format($result['deactivated']) . ' marked as left or completed, '
      . number_format($result['added']) . ' added.');
  }
}
