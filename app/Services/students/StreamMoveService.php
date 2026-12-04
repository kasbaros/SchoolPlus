<?php

namespace App\Services\students;

use App\Models\Classes;
use App\Models\SchoolSubjectSetting;
use App\Models\Scopes\SchoolScope;
use App\Models\StreamMove;
use App\Models\Student;
use App\Models\StudentSubject;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Moves current students between streams of the same level (S2 East → S2 West).
 *
 * Only the class changes. Fees follow the level, so nothing on the statement
 * moves; results keep the class they were written in, so past reports stay
 * as they were. This year's subjects follow the student to the new stream,
 * and any compulsory subject the new stream has that they lack is added.
 * Every move is logged and the latest one per student can be undone.
 */
class StreamMoveService
{
  public function __construct(private EnrolmentService $enrolment)
  {
  }

  /* ---------------------------------------------------------------- streams */

  /** Active classes of the school, lowest level first. */
  public function classes(int $schoolId): Collection
  {
    return Classes::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->whereNull('deleted_at')
      ->where('active', true)
      ->orderBy('level')->orderBy('name')
      ->get();
  }

  /** level => classes, only for levels with two or more streams. */
  public function levels(int $schoolId): Collection
  {
    return $this->classes($schoolId)->groupBy('level')->filter(fn($g) => $g->count() > 1);
  }

  /** Other streams at the same level as this class. */
  public function siblings(Classes $class): Collection
  {
    return $this->classes((int) $class->school_id)
      ->where('level', $class->level)
      ->reject(fn($c) => (int) $c->id === (int) $class->id)
      ->values();
  }

  /** Current students in the given classes. */
  public function students(int $schoolId, array $classIds): Collection
  {
    return $this->currentStudents($schoolId)
      ->whereIn('class_id', $classIds)
      ->orderBy('first_name')->orderBy('surname')
      ->get(['id', 'school_id', 'class_id', 'combination_id', 'student_code', 'legacy_code', 'first_name', 'surname', 'other_names', 'gender']);
  }

  /* ----------------------------------------------------------------- checks */

  /**
   * Things the school should know before moving these students into a
   * stream. Nothing here blocks the move.
   *
   * @return array<int, string[]> student_id => warnings
   */
  public function check(int $schoolId, array $studentIds, Classes $to): array
  {
    $students = $this->currentStudents($schoolId)->whereIn('id', $studentIds)->get();
    if ($students->isEmpty()) {
      return [];
    }

    $year = $this->enrolment->currentYear($schoolId);
    $offered = $this->enrolment->offeredSubjects($to);
    $offeredIds = $offered['compulsory']->merge($offered['electives'])->pluck('id')->map(fn($id) => (int) $id)->flip();

    $rows = StudentSubject::withoutGlobalScope(SchoolScope::class)
      ->with('subject:id,name')
      ->where('school_id', $schoolId)
      ->whereIn('student_id', $students->pluck('id'))
      ->forYear($year)->active()
      ->get()->groupBy('student_id');

    $perStream = SchoolSubjectSetting::forSchool($schoolId)->per_stream_offerings;
    $combos = $perStream ? $this->enrolment->offeredCombinations($to)->keyBy('id') : collect();
    $incoming = $students->whereNotNull('combination_id')->where('class_id', '!=', $to->id)->countBy('combination_id');

    $out = [];
    foreach ($students as $s) {
      $notes = [];
      $missing = $rows->get($s->id, collect())
        ->reject(fn($r) => $offeredIds->has((int) $r->subject_id))
        ->map(fn($r) => $r->subject->name ?? 'a subject')->unique()->values();
      if ($missing->isNotEmpty()) {
        $notes[] = $missing->implode(', ') . ($missing->count() === 1 ? ' is' : ' are') . ' not taught in ' . $to->display_name . '.';
      }

      if ($perStream && $s->combination_id) {
        $c = $combos->get($s->combination_id);
        if (!$c) {
          $notes[] = 'Their combination is not offered in ' . $to->display_name . '.';
        } elseif ($c->places_left !== null && $c->places_left < (int) $incoming->get($s->combination_id, 0)) {
          $notes[] = $c->code . ' has ' . $c->places_left . ' ' . ($c->places_left === 1 ? 'place' : 'places') . ' left in ' . $to->display_name . '.';
        }
      }

      if ($notes) {
        $out[$s->id] = $notes;
      }
    }

    return $out;
  }

  /* ------------------------------------------------------------------- move */

  /**
   * Move students into a stream. Students already there are skipped.
   *
   * @return array{moved:int, skipped:int, added:int}
   */
  public function move(int $schoolId, array $studentIds, int $toClassId, string $reason, ?string $note, int $userId): array
  {
    if (!array_key_exists($reason, StreamMove::REASONS)) {
      throw new RuntimeException('Choose a reason for the move.');
    }

    $to = $this->classes($schoolId)->firstWhere('id', $toClassId);
    if (!$to) {
      throw new RuntimeException('That stream was not found or is no longer active.');
    }

    $ids = array_values(array_unique(array_map('intval', $studentIds)));
    if (!$ids) {
      throw new RuntimeException('Choose at least one student to move.');
    }

    $year = $this->enrolment->currentYear($schoolId);
    $compulsory = $this->enrolment->offeredSubjects($to)['compulsory'];

    return DB::transaction(function () use ($schoolId, $ids, $to, $reason, $note, $userId, $year, $compulsory) {
      $students = $this->currentStudents($schoolId)->whereIn('id', $ids)
        ->with('class:id,level')->lockForUpdate()->get();

      if ($students->count() !== count($ids)) {
        throw new RuntimeException('Some of these students are no longer current students. Reload the page and try again.');
      }
      if ($students->contains(fn($s) => (int) ($s->class->level ?? -1) !== (int) $to->level)) {
        throw new RuntimeException('Students can only move to a stream at the same level.');
      }

      $moved = 0;
      $added = 0;
      $skipped = 0;
      foreach ($students as $student) {
        if ((int) $student->class_id === (int) $to->id) {
          $skipped++;
          continue;
        }
        $fromId = (int) $student->class_id;

        Student::withoutGlobalScopes()->whereKey($student->id)->update(['class_id' => $to->id]);

        $rows = StudentSubject::withoutGlobalScope(SchoolScope::class)
          ->where('school_id', $schoolId)->where('student_id', $student->id)
          ->forYear($year)->active()->get(['id', 'subject_id']);

        $movedRows = $rows->pluck('id')->all();
        if ($movedRows) {
          StudentSubject::withoutGlobalScope(SchoolScope::class)->whereIn('id', $movedRows)->update(['class_id' => $to->id]);
        }

        // Only students already set up on subjects get the new stream's compulsory ones;
        // a student with no rows still sits every subject of their class.
        $addedRows = [];
        if ($rows->isNotEmpty()) {
          $have = $rows->pluck('subject_id')->map(fn($id) => (int) $id)->flip();
          foreach ($compulsory as $subject) {
            if (!$have->has((int) $subject->id)) {
              $addedRows[] = StudentSubject::withoutGlobalScope(SchoolScope::class)->create([
                'school_id' => $schoolId,
                'student_id' => $student->id,
                'subject_id' => $subject->id,
                'class_id' => $to->id,
                'academic_year' => $year,
                'source' => 'compulsory',
                'status' => 'active',
                'enrolled_at' => now()->toDateString(),
                'created_by' => $userId,
              ])->id;
            }
          }
        }

        StreamMove::withoutGlobalScopes()->create([
          'school_id' => $schoolId,
          'student_id' => $student->id,
          'from_class_id' => $fromId,
          'to_class_id' => $to->id,
          'level' => (int) $to->level,
          'academic_year' => $year,
          'reason' => $reason,
          'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
          'subject_changes' => ['moved' => $movedRows, 'added' => $addedRows],
          'moved_by' => $userId,
        ]);

        $moved++;
        $added += count($addedRows);
      }

      return ['moved' => $moved, 'skipped' => $skipped, 'added' => $added];
    });
  }

  /* ------------------------------------------------------------ history/undo */

  public function history(int $schoolId, int $studentId): Collection
  {
    return StreamMove::withoutGlobalScopes()
      ->with(['fromClass', 'toClass', 'mover:id,name', 'undoer:id,name'])
      ->where('school_id', $schoolId)->where('student_id', $studentId)
      ->latest('id')->get();
  }

  /** The student's latest move, if it can still be undone. */
  public function latestUndoable(int $schoolId, int $studentId): ?StreamMove
  {
    $last = StreamMove::withoutGlobalScopes()
      ->where('school_id', $schoolId)->where('student_id', $studentId)
      ->whereNull('undone_at')->latest('id')->first();
    if (!$last) {
      return null;
    }

    $student = Student::withoutGlobalScopes()->where('school_id', $schoolId)->find($studentId, ['id', 'class_id']);

    return $student && (int) $student->class_id === (int) $last->to_class_id ? $last : null;
  }

  /**
   * Which of these moves can still be undone: each student's latest move,
   * while they are still in the stream it put them in. Two queries in total.
   *
   * @return array<int, true> move id => true
   */
  public function undoableIds(int $schoolId, Collection $moves): array
  {
    $live = $moves->whereNull('undone_at');
    if ($live->isEmpty()) {
      return [];
    }
    $studentIds = $live->pluck('student_id')->unique()->all();

    $latest = StreamMove::withoutGlobalScopes()
      ->where('school_id', $schoolId)->whereIn('student_id', $studentIds)->whereNull('undone_at')
      ->selectRaw('student_id, MAX(id) as id')->groupBy('student_id')
      ->pluck('id', 'student_id');
    $classOf = Student::withoutGlobalScopes()
      ->where('school_id', $schoolId)->whereIn('id', $studentIds)
      ->pluck('class_id', 'id');

    $ids = [];
    foreach ($live as $m) {
      if ((int) ($latest[$m->student_id] ?? 0) === (int) $m->id && (int) ($classOf[$m->student_id] ?? 0) === (int) $m->to_class_id) {
        $ids[(int) $m->id] = true;
      }
    }
    return $ids;
  }

  /** Recent moves across the school, newest first. */
  public function recent(int $schoolId, ?int $level = null, int $limit = 15): Collection
  {
    return StreamMove::withoutGlobalScopes()
      ->with(['student:id,first_name,surname,student_code,legacy_code', 'fromClass', 'toClass', 'mover:id,name'])
      ->where('school_id', $schoolId)
      ->when($level !== null, fn($q) => $q->where('level', $level))
      ->latest('id')->limit($limit)->get();
  }

  /** Put the student back in the stream they came from. */
  public function undo(int $schoolId, int $moveId, int $userId): StreamMove
  {
    return DB::transaction(function () use ($schoolId, $moveId, $userId) {
      $move = StreamMove::withoutGlobalScopes()->where('school_id', $schoolId)->lockForUpdate()->findOrFail($moveId);
      if ($move->undone_at) {
        throw new RuntimeException('This move was already undone.');
      }

      $latest = $this->latestUndoable($schoolId, (int) $move->student_id);
      if (!$latest || (int) $latest->id !== (int) $move->id) {
        throw new RuntimeException('Only the latest move can be undone, and only while the student is still in that stream.');
      }

      $from = $this->classes($schoolId)->firstWhere('id', $move->from_class_id);
      if (!$from) {
        throw new RuntimeException('The stream they came from is no longer active, so this move cannot be undone.');
      }

      Student::withoutGlobalScopes()->whereKey($move->student_id)->update(['class_id' => $from->id]);

      $changes = (array) $move->subject_changes;
      if (!empty($changes['moved'])) {
        StudentSubject::withoutGlobalScope(SchoolScope::class)
          ->whereIn('id', $changes['moved'])
          ->where('class_id', $move->to_class_id)->where('status', 'active')
          ->update(['class_id' => $from->id]);
      }
      if (!empty($changes['added'])) {
        StudentSubject::withoutGlobalScope(SchoolScope::class)
          ->whereIn('id', $changes['added'])->where('status', 'active')
          ->delete();
      }

      $move->forceFill(['undone_at' => now(), 'undone_by' => $userId])->save();

      return $move;
    });
  }

  private function currentStudents(int $schoolId)
  {
    return Student::withoutGlobalScopes()
      ->where('school_id', $schoolId)
      ->where('deactivated', false)
      ->where('alumni', false);
  }
}
