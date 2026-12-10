<?php

namespace App\Http\Controllers\others;

use App\Exports\UnebCaExport;
use App\Http\Controllers\Controller;
use App\Services\exams\UceResultCheck;
use App\Services\exams\UnebCaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** UCE school-based assessment: what's ready for UNEB, and the workbook to upload from. */
class UnebCaController extends Controller
{
  public function __construct(private UnebCaService $ca, private UceResultCheck $check)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) Auth::user()->school_id;
    $classes = $this->ca->classes($schoolId);
    $class = $classes->firstWhere('id', (int) $request->query('class'))
      ?? $classes->firstWhere('level', 14)
      ?? $classes->first();

    return view('content.uneb-ca.index', [
      'classes' => $classes,
      'class' => $class,
      'data' => $class ? $this->check->apply($schoolId, $this->ca->gather($schoolId, $class)) : null,
    ]);
  }

  public function download(int $class)
  {
    $schoolId = (int) Auth::user()->school_id;
    $klass = $this->ca->classes($schoolId)->firstWhere('id', $class);
    abort_unless($klass, 404);

    $data = $this->check->apply($schoolId, $this->ca->gather($schoolId, $klass));
    $file = tempnam(sys_get_temp_dir(), 'uneb-ca');
    (new UnebCaExport($data))->write($file);

    $name = sprintf('UNEB-CA_%s_cohort-%s_%s.xlsx',
      Str::slug($klass->display_name ?? $klass->name), $data['cohort'], now()->format('Y-m-d'));

    return response()->download($file, $name)->deleteFileAfterSend();
  }
}
