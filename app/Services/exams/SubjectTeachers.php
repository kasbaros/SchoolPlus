<?php

namespace App\Services\exams;

use App\Models\Exam;
use App\Models\School;
use App\Models\User;
use App\Services\audit\AuditTrail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who teaches which subject in which class, per academic year (teacher_assignments),
 * and the school's optional rule that only that teacher enters the subject's marks.
 *
 * The rule is kept in schools.report_card_settings['marks_by_subject_teacher'] and is
 * off by default. When it is on:
 *  - a subject with a teacher set for the class and year: only that teacher enters its marks;
 *  - a subject with no teacher set stays open to anyone allowed to enter marks;
 *  - people who can `manage exams` (the DOS, the head teacher) and admins can always enter marks.
 * Every marks save path calls marksProblem() first.
 */
class SubjectTeachers
{
  public const RULE_KEY = 'marks_by_subject_teacher';

  /** Academic years that have terms, newest first; the current year first if none. */
  public function years(int $schoolId): Collection
  {
    return DB::table('terms')->where('school_id', $schoolId)->whereNotNull('academic_year')
      ->distinct()->orderByDesc('academic_year')->pluck('academic_year')->map(fn($y) => (string) $y)->values();
  }

  public function currentYear(int $schoolId): string
  {
    $year = DB::table('terms')->where('school_id', $schoolId)->where('is_current', true)->value('academic_year');
    return (string) ($year ?: $this->years($schoolId)->first() ?: now()->year);
  }

  /** Classes that have subjects set up, with how many have a teacher this year. */
  public function classes(int $schoolId, string $year): Collection
  {
    $subjects = DB::table('class_subject')->where('school_id', $schoolId)->where('is_active', true)
      ->selectRaw('class_id, count(distinct subject_id) n')->groupBy('class_id')->pluck('n', 'class_id');
    if ($subjects->isEmpty()) {
      return collect();
    }
    $set = DB::table('teacher_assignments as ta')
      ->join('class_subject as cs', fn($j) => $j->on('cs.class_id', '=', 'ta.class_id')->on('cs.subject_id', '=', 'ta.subject_id')->where('cs.is_active', true))
      ->where('ta.school_id', $schoolId)->where('ta.academic_year', $year)
      ->selectRaw('ta.class_id, count(distinct ta.subject_id) n')->groupBy('ta.class_id')->pluck('n', 'ta.class_id');

    return DB::table('classes')->where('school_id', $schoolId)->whereIn('id', $subjects->keys())
      ->whereNull('deleted_at')->orderBy('level')->orderBy('name')->get(['id', 'name', 'level', 'class_teacher_id'])
      ->map(fn($c) => (object) [
        'id' => (int) $c->id,
        'label' => $this->classLabel($c),
        'subjects' => (int) $subjects[$c->id],
        'set' => (int) ($set[$c->id] ?? 0),
        'class_teacher_id' => $c->class_teacher_id ? (int) $c->class_teacher_id : null,
      ]);
  }

  /** "S1 Wise": the level's short name and the stream name. */
  public function classLabel(object $class): string
  {
    $short = app(\App\Services\promotions\PromotionService::class)->levelNames()[(int) $class->level] ?? null;
    $name = trim((string) $class->name);
    if ($name === '' || strtoupper($name) === 'N/A') {
      return $short ?? ('Level ' . (int) $class->level);
    }
    return $short ? $short . ' ' . $name : $name;
  }

  /** Active teachers, with whether each can sign in. */
  public function teachers(int $schoolId): Collection
  {
    $withLogin = DB::table('users')->where('school_id', $schoolId)
      ->where(fn($q) => $q->whereNotNull('teacher_id')->orWhereNotNull('email'))
      ->get(['teacher_id', 'email']);
    $ids = $withLogin->pluck('teacher_id')->filter()->map(fn($id) => (int) $id)->all();
    $emails = $withLogin->pluck('email')->filter()->map(fn($e) => strtolower($e))->all();

    return DB::table('teachers as t')->leftJoin('departments as d', 'd.id', '=', 't.department_id')
      ->where('t.school_id', $schoolId)->where('t.status', 'active')
      ->orderBy('t.first_name')->orderBy('t.last_name')
      ->get(['t.id', 't.first_name', 't.last_name', 't.email', 't.subject_specialization', 't.other_subjects', 'd.name as department'])
      ->map(function ($t) use ($ids, $emails) {
        $other = json_decode((string) $t->other_subjects, true);
        return (object) [
          'id' => (int) $t->id,
          'name' => trim($t->first_name . ' ' . $t->last_name),
          'initials' => mb_strtoupper(mb_substr((string) $t->first_name, 0, 1) . mb_substr((string) $t->last_name, 0, 1)),
          'department' => $t->department,
          'teaches' => array_values(array_filter(array_merge([(string) $t->subject_specialization], is_array($other) ? array_map('strval', $other) : []))),
          'can_sign_in' => in_array((int) $t->id, $ids, true) || ($t->email && in_array(strtolower($t->email), $emails, true)),
        ];
      })->keyBy('id');
  }

  /** One class's subjects with their teacher (if set) and a suggestion (if not). */
  public function board(int $schoolId, int $classId, string $year, Collection $teachers, array $loads): Collection
  {
    $set = DB::table('teacher_assignments')->where('school_id', $schoolId)->where('class_id', $classId)
      ->where('academic_year', $year)->pluck('teacher_id', 'subject_id');

    return DB::table('class_subject as cs')->join('subjects as s', 's.id', '=', 'cs.subject_id')
      ->where('cs.school_id', $schoolId)->where('cs.class_id', $classId)->where('cs.is_active', true)
      ->orderBy('cs.sort_order')->orderBy('s.name')
      ->get(['s.id', 's.name', 's.code', 'cs.periods_per_week', 'cs.is_compulsory'])
      ->unique('id')
      ->map(function ($s) use ($set, $teachers, $loads) {
        $teacherId = isset($set[$s->id]) ? (int) $set[$s->id] : null;
        $matches = $this->matching((string) $s->name, $teachers);
        $suggest = null;
        if (!$teacherId && $matches->isNotEmpty()) {
          // The matching teacher with the lightest load this year.
          $suggest = $matches->sortBy(fn($t) => $loads[$t->id]['periods'] ?? 0)->first();
        }
        return (object) [
          'id' => (int) $s->id,
          'name' => $s->name,
          'code' => $s->code,
          'periods' => $s->periods_per_week !== null ? (int) $s->periods_per_week : null,
          'teacher' => $teacherId ? ($teachers[$teacherId] ?? null) : null,
          'teacher_id' => $teacherId,
          'suggest' => $suggest,
          'others' => $matches->reject(fn($t) => $t->id === ($teacherId ?? $suggest?->id))->values(),
        ];
      })->values();
  }

  /** Teachers whose listed subjects match a subject name ("Math" matches "Mathematics"). */
  public function matching(string $subject, Collection $teachers): Collection
  {
    $sub = $this->norm($subject);
    return $teachers->filter(function ($t) use ($sub) {
      foreach ($t->teaches as $listed) {
        $l = $this->norm($listed);
        if (mb_strlen($l) >= 3 && ($l === $sub || str_starts_with($sub, $l) || str_starts_with($l, $sub))) {
          return true;
        }
      }
      return false;
    })->values();
  }

  private function norm(string $s): string
  {
    return trim(preg_replace('/\s+/', ' ', str_replace('&', 'and', mb_strtolower($s))));
  }

  /** Per teacher: subjects taught and periods a week in the year. */
  public function loads(int $schoolId, string $year): array
  {
    return DB::table('teacher_assignments as ta')
      ->leftJoin('class_subject as cs', fn($j) => $j->on('cs.class_id', '=', 'ta.class_id')->on('cs.subject_id', '=', 'ta.subject_id'))
      ->where('ta.school_id', $schoolId)->where('ta.academic_year', $year)
      ->selectRaw('ta.teacher_id, count(distinct ta.class_id, ta.subject_id) subjects, coalesce(sum(cs.periods_per_week), 0) periods')
      ->groupBy('ta.teacher_id')->get()
      ->mapWithKeys(fn($r) => [(int) $r->teacher_id => ['subjects' => (int) $r->subjects, 'periods' => (int) $r->periods]])->all();
  }

  /**
   * Set (or clear, with a null teacher) one subject's teacher for a class and year.
   *
   * @return string|null a problem in plain words, or null when saved
   */
  public function assign(int $schoolId, int $classId, int $subjectId, string $year, ?int $teacherId, ?User $by = null): ?string
  {
    $offered = DB::table('class_subject')->where('school_id', $schoolId)->where('class_id', $classId)
      ->where('subject_id', $subjectId)->where('is_active', true)->exists();
    if (!$offered) {
      return 'That subject is not taught in this class.';
    }
    if ($teacherId && !DB::table('teachers')->where('id', $teacherId)->where('school_id', $schoolId)->where('status', 'active')->exists()) {
      return 'That teacher is not an active teacher at this school.';
    }

    $before = DB::table('teacher_assignments')->where('school_id', $schoolId)->where('class_id', $classId)
      ->where('subject_id', $subjectId)->where('academic_year', $year)->value('teacher_id');
    if ((int) $before === (int) $teacherId) {
      return null;
    }

    DB::transaction(function () use ($schoolId, $classId, $subjectId, $year, $teacherId) {
      DB::table('teacher_assignments')->where('school_id', $schoolId)->where('class_id', $classId)
        ->where('subject_id', $subjectId)->where('academic_year', $year)->delete();
      if ($teacherId) {
        DB::table('teacher_assignments')->insert([
          'school_id' => $schoolId, 'teacher_id' => $teacherId, 'class_id' => $classId, 'subject_id' => $subjectId,
          'academic_year' => $year, 'created_at' => now(), 'updated_at' => now(),
        ]);
      }
    });

    AuditTrail::record('academics', 'subject_teacher_set',
      $teacherId ? 'set a subject teacher' : 'cleared a subject teacher', null,
      ['class_id' => $classId, 'subject_id' => $subjectId, 'year' => $year, 'from_teacher' => $before ? (int) $before : null, 'to_teacher' => $teacherId],
      $by, $schoolId);

    return null;
  }

  /** Copy one year's teachers into another, only where the class still has the subject and nothing is set yet. */
  public function copyYear(int $schoolId, string $from, string $to, ?User $by = null): int
  {
    $active = DB::table('teachers')->where('school_id', $schoolId)->where('status', 'active')->pluck('id')->flip();
    $offered = DB::table('class_subject')->where('school_id', $schoolId)->where('is_active', true)
      ->get(['class_id', 'subject_id'])->map(fn($r) => $r->class_id . ':' . $r->subject_id)->flip();
    $taken = DB::table('teacher_assignments')->where('school_id', $schoolId)->where('academic_year', $to)
      ->get(['class_id', 'subject_id'])->map(fn($r) => $r->class_id . ':' . $r->subject_id)->flip();

    $rows = DB::table('teacher_assignments')->where('school_id', $schoolId)->where('academic_year', $from)->get()
      ->filter(fn($r) => isset($active[$r->teacher_id]) && isset($offered[$r->class_id . ':' . $r->subject_id]) && !isset($taken[$r->class_id . ':' . $r->subject_id]))
      ->unique(fn($r) => $r->class_id . ':' . $r->subject_id)
      ->map(fn($r) => [
        'school_id' => $schoolId, 'teacher_id' => $r->teacher_id, 'class_id' => $r->class_id, 'subject_id' => $r->subject_id,
        'academic_year' => $to, 'created_at' => now(), 'updated_at' => now(),
      ])->values()->all();

    if ($rows) {
      DB::table('teacher_assignments')->insert($rows);
      AuditTrail::record('academics', 'subject_teachers_copied', "copied {$from}'s subject teachers to {$to}", null,
        ['from' => $from, 'to' => $to, 'count' => count($rows)], $by, $schoolId);
    }
    return count($rows);
  }

  // ---------- The marks rule ----------

  public function ruleOn(int $schoolId): bool
  {
    $settings = School::withoutGlobalScopes()->whereKey($schoolId)->value('report_card_settings');
    $settings = is_array($settings) ? $settings : (json_decode((string) $settings, true) ?: []);
    return (bool) ($settings[self::RULE_KEY] ?? false);
  }

  public function setRule(int $schoolId, bool $on, ?User $by = null): void
  {
    $school = School::withoutGlobalScopes()->findOrFail($schoolId);
    $settings = $school->report_card_settings ?? [];
    $settings[self::RULE_KEY] = $on;
    $school->report_card_settings = $settings;
    $school->saveQuietly();

    AuditTrail::record('academics', 'marks_rule_changed',
      $on ? 'turned on: only the subject teacher enters marks' : 'turned off: only the subject teacher enters marks',
      null, ['on' => $on], $by, $schoolId);
  }

  /** The teacher record behind a sign-in account, if any. */
  public function teacherIdOf(User $user): ?int
  {
    if ($user->teacher_id) {
      return (int) $user->teacher_id;
    }
    if (!$user->email) {
      return null;
    }
    $id = DB::table('teachers')->where('school_id', $user->school_id)->where('email', $user->email)->value('id');
    return $id ? (int) $id : null;
  }

  /** The academic year an exam's marks belong to. */
  public function yearOf(Exam $exam): string
  {
    return (string) ($exam->academic_year ?: $exam->term?->academic_year ?: $this->currentYear((int) $exam->school_id));
  }

  /**
   * Why this person may not enter this subject's marks for this class, or null if they may.
   * Only ever says no when the school has turned the rule on.
   */
  public function marksProblem(User $user, Exam $exam, int $classId, int $subjectId): ?string
  {
    $schoolId = (int) $exam->school_id;
    if (!$this->ruleOn($schoolId) || $user->can('manage exams')) {
      return null;
    }
    $assigned = DB::table('teacher_assignments')->where('school_id', $schoolId)->where('class_id', $classId)
      ->where('subject_id', $subjectId)->where('academic_year', $this->yearOf($exam))->pluck('teacher_id')
      ->map(fn($id) => (int) $id);
    if ($assigned->isEmpty()) {
      return null; // no teacher set: open to anyone allowed to enter marks
    }
    $mine = $this->teacherIdOf($user);
    if ($mine && $assigned->contains($mine)) {
      return null;
    }

    $who = DB::table('teachers')->whereIn('id', $assigned)->get(['first_name', 'last_name'])
      ->map(fn($t) => trim($t->first_name . ' ' . $t->last_name))->implode(' or ');
    $subject = DB::table('subjects')->where('id', $subjectId)->value('name') ?: 'this subject';

    return "Only {$who} enters {$subject} marks for this class. The DOS or the head teacher can also enter them.";
  }
}
