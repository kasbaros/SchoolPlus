<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\ReportCardIssue;
use App\Models\ReportCardRemark;
use App\Models\School;
use App\Models\Student;
use App\Services\reports\ReportCardSettings;
use App\Services\reports\TermReportCards;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Term report cards for every level: the class page, each card, the class PDF, the summary sheet and comments. */
class TermReportCardController extends Controller
{
  public function __construct(private TermReportCards $cards)
  {
  }

  private function schoolId(): int
  {
    return (int) Auth::user()->school_id;
  }

  /** The chosen term and class, defaulting to the current term and the first class. */
  private function pick(Request $request): array
  {
    $schoolId = $this->schoolId();
    $terms = $this->cards->terms($schoolId);
    $classes = $this->cards->classes($schoolId);
    $term = $terms->firstWhere('id', (int) $request->query('term'))
      ?? $terms->firstWhere('is_current', true)
      ?? $terms->first();
    $class = $classes->firstWhere('id', (int) $request->query('class'))
      ?? $classes->firstWhere(fn($c) => $c->students_count > 0)
      ?? $classes->first();

    return [$terms, $classes, $term, $class];
  }

  public function index(Request $request)
  {
    [$terms, $classes, $term, $class] = $this->pick($request);
    $school = School::findOrFail($this->schoolId());

    return view('content.term-cards.index', [
      'terms' => $terms,
      'classes' => $classes,
      'term' => $term,
      'class' => $class,
      'cards' => $term && $class ? $this->cards->status($this->schoolId(), $term->id, $class->id) : [],
      'level' => TermReportCards::levelOf($class),
      'settings' => ReportCardSettings::for($school),
    ]);
  }

  /** One learner's card in the browser, with print and download. */
  public function show(Request $request, int $student)
  {
    $termId = (int) $request->query('term');
    $card = $this->cards->card($this->schoolId(), $termId, $student);
    $cards = $this->cards->issue([$card], Auth::id());

    return view('content.term-cards.pdf.document', [
      'cards' => $cards,
      'pdf' => false,
      'downloadUrl' => route('term-cards.pdf', ['student' => $student, 'term' => $termId]),
      'backUrl' => route('report-cards.index', ['term' => $termId, 'class' => $card['class']->id]),
      'commentsUrl' => route('term-cards.comments', ['term' => $termId, 'class' => $card['class']->id]),
    ]);
  }

  public function pdf(Request $request, int $student)
  {
    $termId = (int) $request->query('term');
    $cards = $this->cards->issue([$this->cards->card($this->schoolId(), $termId, $student)], Auth::id());
    $card = $cards[0];

    return $this->render($cards, 'portrait')
      ->download('Report_' . Str::slug($card['name'], '_') . '_' . Str::slug($card['termLabel'], '_') . '.pdf');
  }

  /** Every assessed learner's card for the class, in one PDF. */
  public function classPdf(Request $request, int $class)
  {
    @set_time_limit(600);
    $termId = (int) $request->query('term');
    $klass = Classes::withoutGlobalScopes()->where('school_id', $this->schoolId())->findOrFail($class);
    $cards = $this->cards->classCards($this->schoolId(), $termId, $class);
    abort_if(!$cards, 404, 'No learner in this class has marks for the term yet.');
    $cards = $this->cards->issue($cards, Auth::id());

    return $this->render($cards, 'portrait')
      ->download('Reports_' . Str::slug($klass->display_name, '_') . '_' . Str::slug($cards[0]['termLabel'], '_') . '.pdf');
  }

  /** The class summary sheet (landscape). */
  public function summary(Request $request, int $class)
  {
    $termId = (int) $request->query('term');
    $cards = $this->cards->classCards($this->schoolId(), $termId, $class);
    abort_if(!$cards, 404, 'No learner in this class has marks for the term yet.');

    $pdf = Pdf::loadView('content.term-cards.pdf.summary', ['cards' => $cards, 'pdf' => true])->setPaper('A4', 'landscape');
    $name = 'Summary_' . Str::slug($cards[0]['classLabel'], '_') . '_' . Str::slug($cards[0]['termLabel'], '_') . '.pdf';

    return $request->boolean('view') ? $pdf->stream($name) : $pdf->download($name);
  }

  private function render(array $cards, string $orientation)
  {
    return Pdf::loadView('content.term-cards.pdf.document', ['cards' => $cards, 'pdf' => true])
      ->setPaper('A4', $orientation);
  }

  // ------------------------------------------------------- comments & photos

  public function comments(Request $request)
  {
    [$terms, $classes, $term, $class] = $this->pick($request);

    return view('content.term-cards.comments', [
      'terms' => $terms,
      'classes' => $classes,
      'term' => $term,
      'class' => $class,
      'cards' => $term && $class ? $this->cards->status($this->schoolId(), $term->id, $class->id) : [],
      'conducts' => ['Excellent', 'Very good', 'Good', 'Fair', 'Needs improvement'],
    ]);
  }

  public function saveRemark(Request $request): JsonResponse
  {
    $data = $request->validate([
      'student_id' => 'required|integer',
      'term_id' => 'required|integer',
      'field' => 'required|in:class_teacher_comment,head_teacher_comment,conduct',
      'value' => 'nullable|string|max:600',
    ]);
    $schoolId = $this->schoolId();
    abort_unless(Student::withoutGlobalScopes()->where('school_id', $schoolId)->whereKey($data['student_id'])->exists(), 404);
    abort_unless(\App\Models\Term::withoutGlobalScopes()->where('school_id', $schoolId)->whereKey($data['term_id'])->exists(), 404);

    $remark = ReportCardRemark::withoutGlobalScopes()->firstOrNew([
      'school_id' => $schoolId, 'student_id' => $data['student_id'], 'term_id' => $data['term_id'],
    ]);
    $remark->{$data['field']} = filled($data['value']) ? trim($data['value']) : null;
    $remark->updated_by = Auth::id();
    $remark->save();

    return response()->json(['ok' => true, 'saved_at' => now()->format('H:i')]);
  }

  /** Fill every empty comment in the class with its suggestion. */
  public function fillSuggestions(Request $request, int $class): JsonResponse
  {
    $termId = (int) $request->input('term_id');
    $field = $request->input('field') === 'head' ? 'head' : 'class';
    $column = $field === 'head' ? 'head_teacher_comment' : 'class_teacher_comment';
    $filled = 0;
    foreach ($this->cards->status($this->schoolId(), $termId, $class) as $card) {
      $suggestion = $card['remarks']['suggested'][$field] ?? '';
      if ($card['remarks'][$field . '_saved'] || $suggestion === '') {
        continue;
      }
      $remark = ReportCardRemark::withoutGlobalScopes()->firstOrNew([
        'school_id' => $this->schoolId(), 'student_id' => $card['student']->id, 'term_id' => $termId,
      ]);
      $remark->{$column} = $suggestion;
      $remark->updated_by = Auth::id();
      $remark->save();
      $filled++;
    }

    return response()->json(['ok' => true, 'filled' => $filled]);
  }

  public function uploadPhoto(Request $request, int $student): JsonResponse
  {
    $request->validate(['photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:4096']);
    $learner = Student::withoutGlobalScopes()->where('school_id', $this->schoolId())->findOrFail($student);

    $path = $this->storeSquare($request->file('photo')->getRealPath(), $learner);
    if ($learner->photo && $learner->photo !== $path) {
      Storage::disk('public')->delete($learner->photo);
    }
    $learner->forceFill(['photo' => $path])->save();

    return response()->json(['ok' => true, 'url' => asset('storage/' . $path)]);
  }

  public function removePhoto(int $student): JsonResponse
  {
    $learner = Student::withoutGlobalScopes()->where('school_id', $this->schoolId())->findOrFail($student);
    if ($learner->photo) {
      Storage::disk('public')->delete($learner->photo);
    }
    $learner->forceFill(['photo' => null])->save();

    return response()->json(['ok' => true]);
  }

  /** Crop to a centred square and shrink to 360px, saved as JPEG. */
  private function storeSquare(string $file, Student $learner): string
  {
    $src = @imagecreatefromstring((string) file_get_contents($file));
    abort_unless($src, 422, 'That file could not be read as an image.');
    $w = imagesx($src);
    $h = imagesy($src);
    $side = min($w, $h);
    $out = imagecreatetruecolor(360, 360);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 4), 360, 360, $side, $side);
    ob_start();
    imagejpeg($out, null, 85);
    $jpeg = ob_get_clean();
    imagedestroy($src);
    imagedestroy($out);

    $path = 'student-photos/' . $learner->school_id . '/' . $learner->id . '-' . Str::lower(Str::random(8)) . '.jpg';
    Storage::disk('public')->put($path, $jpeg);

    return $path;
  }

  // ---------------------------------------------------------------- settings

  public function saveSettings(Request $request)
  {
    $school = School::findOrFail($this->schoolId());
    ReportCardSettings::save($school, $request->all());

    return back()->with('success', 'Report card settings saved.');
  }

  // ------------------------------------------------------------------ public

  /** What a card's QR code opens: proof the card came from the school. */
  public function verify(string $code)
  {
    $issue = ReportCardIssue::withoutGlobalScopes()->with('school')->where('code', Str::upper($code))->first();

    return response()->view('content.term-cards.verify', ['issue' => $issue], $issue ? 200 : 404);
  }
}
