<?php


namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class LogResourceViewerController extends Controller
{
  public function index(): View|\Illuminate\Foundation\Application|Factory|Application
  {
    $logFiles = File::glob(storage_path('logs/school_fees-*.log'));

    $logs = collect($logFiles)->map(function ($file) {
      return [
        'filename' => basename($file),
        'date' => str_replace(['school_fees-', '.log'], '', basename($file)),
        'size' => File::size($file),
        'last_modified' => File::lastModified($file)
      ];
    })->sortByDesc('date')->values();

    return view('resources.detailed', compact('logs'));
  }

  /** How much of the end of a log file one request may return. */
  private const TAIL_BYTES = 512 * 1024;

  public function show(Request $request): JsonResponse
  {
    $filename = (string) $request->query('filename', '');

    // Only files listed by index() are readable: exact basename match against the
    // glob, so "../.env" and friends never resolve.
    $allowed = collect(File::glob(storage_path('logs/school_fees-*.log')))
      ->map(fn ($f) => basename($f))
      ->filter(fn ($f) => preg_match('/^school_fees-\d{4}-\d{2}-\d{2}\.log$/', $f));

    if (!$allowed->contains($filename)) {
      return response()->json(['error' => 'Log file not found'], 404);
    }

    $logPath = storage_path('logs/' . $filename);
    $size = File::size($logPath);
    $offset = max(0, $size - self::TAIL_BYTES);

    $handle = fopen($logPath, 'rb');
    fseek($handle, $offset);
    $contents = stream_get_contents($handle);
    fclose($handle);

    // Drop the partial first line when we started mid-file.
    if ($offset > 0 && ($nl = strpos($contents, "\n")) !== false) {
      $contents = substr($contents, $nl + 1);
    }

    return response()->json([
      'content' => $contents,
      'truncated' => $offset > 0,
      'size' => $size,
    ]);
  }
}
