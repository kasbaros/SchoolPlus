<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\AssessmentTopic;
use App\Models\Student;
use App\Models\Term;
use App\Models\TopicScore;
use App\Services\exams\AssessmentRules;
use App\Services\exams\TopicScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * O-level topic scores: teachers list a subject's topics for a class and
 * term, then score each learner 1, 2 or 3 per topic.
 */
class TopicScoreController extends Controller
{
  public function __construct(private TopicScoreService $topics)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) Auth::user()->school_id;

    $classes = $this->topics->classes($schoolId);
    $subjects = $this->topics->subjects($schoolId);
    $terms = $this->topics->terms($schoolId);

    $class = $classes->firstWhere('id', (int) $request->query('class'));
    $subject = $subjects->firstWhere('id', (int) $request->query('subject'));
    $term = $terms->firstWhere('id', (int) $request->query('term'))
      ?? $terms->firstWhere('is_current', true)
      ?? $terms->first();

    $topics = collect();
    $learners = collect();
    $grid = [];

    if ($class && $subject && $term) {
      $topics = $this->topics->topics($schoolId, $subject->id, (int) $class->level, AssessmentRules::termNumber($term->type));
      $learners = $this->topics->learners($schoolId, $class, $subject->id, (string) $term->academic_year);
      $grid = $this->topics->grid($schoolId, $topics->pluck('id'), $term->id);
    }

    return view('content.topic-scores.index', [
      'classes' => $classes,
      'subjects' => $subjects,
      'terms' => $terms,
      'class' => $class,
      'subject' => $subject,
      'term' => $term,
      'topics' => $topics,
      'learners' => $learners,
      'grid' => $grid,
      'scoreLabels' => config('assessment.o_level.topic_scores'),
      'canEdit' => Auth::user()->can('enter marks'),
    ]);
  }

  /** Add one or more topics (one per line). */
  public function storeTopics(Request $request): RedirectResponse
  {
    $schoolId = (int) Auth::user()->school_id;
    $data = $request->validate([
      'subject_id' => 'required|integer',
      'class_id' => 'required|integer',
      'term_id' => 'required|integer',
      'names' => 'required|string|max:4000',
    ]);

    $class = $this->topics->classes($schoolId)->firstWhere('id', (int) $data['class_id']);
    $subject = $this->topics->subjects($schoolId)->firstWhere('id', (int) $data['subject_id']);
    $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)->find($data['term_id']);
    abort_unless($class && $subject && $term, 404);

    $termNumber = AssessmentRules::termNumber($term->type);
    $existing = $this->topics->topics($schoolId, $subject->id, (int) $class->level, $termNumber);
    $known = $existing->map(fn($t) => mb_strtolower($t->name))->all();
    $order = (int) $existing->max('sort_order');

    $added = 0;
    foreach (preg_split('/\R/', $data['names']) as $line) {
      $name = trim(preg_replace('/^\s*(\d+[.)]|[-•*])\s*/u', '', $line));
      if ($name === '' || in_array(mb_strtolower($name), $known, true)) {
        continue;
      }
      AssessmentTopic::create([
        'school_id' => $schoolId,
        'subject_id' => $subject->id,
        'class_level' => (int) $class->level,
        'term_number' => $termNumber,
        'name' => mb_substr($name, 0, 160),
        'sort_order' => ++$order,
      ]);
      $known[] = mb_strtolower($name);
      $added++;
    }

    return back()->with('status', $added
      ? $added . ' ' . str('topic')->plural($added) . ' added.'
      : 'Those topics are already on the list.');
  }

  public function renameTopic(Request $request, int $topic): RedirectResponse
  {
    $data = $request->validate(['name' => 'required|string|max:160']);
    $model = $this->ownTopic($topic);
    $model->update(['name' => trim($data['name'])]);

    return back()->with('status', 'Topic renamed.');
  }

  public function destroyTopic(int $topic): RedirectResponse
  {
    $model = $this->ownTopic($topic);
    $count = $model->scores()->count();
    $name = $model->name;
    $model->delete();

    return back()->with('status', "Removed “{$name}”" . ($count ? " and its {$count} " . str('score')->plural($count) : '') . '.');
  }

  /** Save, change or clear one learner's score on one topic. */
  public function saveScore(Request $request): JsonResponse
  {
    $schoolId = (int) Auth::user()->school_id;
    $data = $request->validate([
      'topic_id' => 'required|integer',
      'student_id' => 'required|integer',
      'term_id' => 'required|integer',
      'score' => 'nullable|integer|in:1,2,3',
    ]);

    $topic = $this->ownTopic((int) $data['topic_id']);
    $student = Student::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($data['student_id']);
    $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($data['term_id']);

    if (AssessmentRules::termNumber($term->type) !== $topic->term_number) {
      return response()->json(['message' => 'That topic belongs to another term.'], 422);
    }

    $keys = ['topic_id' => $topic->id, 'student_id' => $student->id, 'term_id' => $term->id];

    if (empty($data['score'])) {
      TopicScore::withoutGlobalScopes()->where('school_id', $schoolId)->where($keys)->delete();
      return response()->json(['score' => null]);
    }

    TopicScore::withoutGlobalScopes()->updateOrCreate(
      $keys + ['school_id' => $schoolId],
      ['class_id' => $student->class_id, 'score' => (int) $data['score'], 'entered_by' => Auth::id()]
    );

    return response()->json(['score' => (int) $data['score'], 'label' => AssessmentRules::topicLabel((int) $data['score'])]);
  }

  private function ownTopic(int $id): AssessmentTopic
  {
    return AssessmentTopic::withoutGlobalScopes()
      ->where('school_id', Auth::user()->school_id)
      ->findOrFail($id);
  }
}
