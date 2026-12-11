<?php

namespace App\Services\exams;

use App\Models\Classes;
use App\Models\Exam;
use App\Models\Result;
use App\Models\ResultSummary;
use App\Services\subjects\EnrolmentService;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Whole-class mark entry from one Excel sheet: a row per learner, a column per
 * subject in the exam. Row 2 (hidden) holds the subject ids so renamed
 * headings still match. Blank cells are left alone; nothing is deleted.
 * Subjects marked per paper (A-level) stay on the mark sheet.
 */
class BulkMarks
{
  /** Row of the column headings (title lines sit above it). */
  public const HEAD_ROW = 4;

  public function className(Classes $class): string
  {
    return (string) ($class->display_name ?: $class->name);
  }

  /** "S1 Wise · A1 (Activity of integration) · 3rd Term 2026" */
  public function sheetFor(Exam $exam, Classes $class): string
  {
    $term = $exam->term ? trim($exam->term->type . ' ' . $exam->term->academic_year) : '';
    return implode(' · ', array_filter([$this->className($class), $exam->name . ' (' . (\App\Models\Exam::TYPES[$exam->type] ?? $exam->type) . ')', $term]));
  }

  /** Subjects in the exam that the class takes and that take one mark each. */
  public function subjects(Exam $exam, array $map): Collection
  {
    return $exam->subjects
      ->filter(fn($s) => !Result::paperMode((int) $exam->id, (int) $s->id) && Result::enrolledCount($map, (int) $s->id) > 0)
      ->values();
  }

  public function template(Exam $exam, Classes $class): Spreadsheet
  {
    [$students, $map] = Result::roster((int) $exam->id, (int) $class->id);
    $subjects = $this->subjects($exam, $map);
    $isActivity = AssessmentRules::isActivity($exam->education_level, $exam->type);

    $existing = Result::withoutGlobalScopes()
      ->where('exam_id', $exam->id)
      ->where('class_id', $class->id)
      ->whereNotNull('score')
      ->get(['student_id', 'subject_id', 'score'])
      ->mapWithKeys(fn($r) => [$r->student_id . ':' . $r->subject_id => (float) $r->score]);

    $book = new Spreadsheet();
    $sheet = $book->getActiveSheet();
    $sheet->setTitle('Marks');

    // Which class, exam and term the sheet is for: on the sheet and in the file.
    $title = $this->sheetFor($exam, $class);
    $book->getProperties()->setTitle($title)
      ->setCustomProperty('class_id', (string) $class->id)
      ->setCustomProperty('class_name', $this->className($class))
      ->setCustomProperty('exam_id', (string) $exam->id)
      ->setCustomProperty('exam_name', (string) $exam->name);
    $sheet->setCellValue('A1', $title);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    $sheet->setCellValue('A2', $isActivity
      ? 'All subjects for the class. Scores from 0.9 to 3.0. Grey cells: the learner does not take that subject. Blank cells are left as they are.'
      : 'All subjects for the class. Marks out of ' . rtrim(rtrim(number_format((float) $exam->max_score, 2), '0'), '.') . '. Grey cells: the learner does not take that subject. Blank cells are left as they are.');
    $sheet->getStyle('A2')->getFont()->setItalic(true);

    $head = self::HEAD_ROW;
    $ids = $head + 1;
    $sheet->setCellValue("A{$head}", 'Learner no');
    $sheet->setCellValue("B{$head}", 'Name');
    $sheet->setCellValue("A{$ids}", '#subject ids');
    foreach ($subjects as $i => $s) {
      $col = Coordinate::stringFromColumnIndex($i + 3);
      $sheet->setCellValue("{$col}{$head}", trim(($s->code ? $s->code . ' ' : '') . $s->name));
      $sheet->setCellValue("{$col}{$ids}", (int) $s->id);
      $sheet->getColumnDimension($col)->setWidth(max(10, min(22, strlen($s->name) + 6)));
    }
    $sheet->getRowDimension($ids)->setVisible(false);
    $last = Coordinate::stringFromColumnIndex(max(2, $subjects->count() + 2));
    $sheet->getStyle("A{$head}:{$last}{$head}")->getFont()->setBold(true);
    $sheet->getColumnDimension('A')->setWidth(16);
    $sheet->getColumnDimension('B')->setWidth(30);
    $sheet->freezePane('C' . ($ids + 1));

    $row = $ids + 1;
    foreach ($students as $st) {
      $sheet->setCellValueExplicit("A{$row}", (string) $st->student_code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValue("B{$row}", trim(implode(' ', array_filter([$st->first_name, $st->other_names, $st->surname]))));
      foreach ($subjects as $i => $s) {
        $col = Coordinate::stringFromColumnIndex($i + 3);
        if (!EnrolmentService::takes($map, (int) $st->id, (int) $s->id)) {
          $sheet->getStyle("{$col}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
          continue;
        }
        $have = $existing[$st->id . ':' . $s->id] ?? null;
        if ($have !== null) {
          $sheet->setCellValue("{$col}{$row}", $have);
        }
      }
      $row++;
    }

    return $book;
  }

  /**
   * Read a filled sheet. Returns marks by subject, plus problems and counts,
   * without saving anything.
   */
  public function read(Exam $exam, Classes $class, string $path): array
  {
    [$students, $map] = Result::roster((int) $exam->id, (int) $class->id);
    $subjects = $this->subjects($exam, $map)->keyBy('id');
    $byCode = $students->keyBy(fn($s) => strtoupper(trim((string) $s->student_code)));
    $names = $students->mapWithKeys(fn($s) => [$s->id => trim($s->first_name . ' ' . $s->surname)]);

    $book = IOFactory::load($path);

    // A sheet downloaded for another class or exam is refused.
    $props = $book->getProperties();
    $forClass = $props->isCustomPropertySet('class_id') ? (string) $props->getCustomPropertyValue('class_id') : null;
    $forExam = $props->isCustomPropertySet('exam_id') ? (string) $props->getCustomPropertyValue('exam_id') : null;
    if ($forClass !== null && $forClass !== (string) $class->id) {
      return ['error' => 'This sheet was downloaded for ' . ($props->getCustomPropertyValue('class_name') ?: 'another class')
        . ', not ' . $this->className($class) . '. Download the ' . $this->className($class) . ' sheet and use that.'];
    }
    if ($forExam !== null && $forExam !== (string) $exam->id) {
      return ['error' => 'This sheet was downloaded for ' . ($props->getCustomPropertyValue('exam_name') ?: 'another exam')
        . ', not ' . $exam->name . '. Download the sheet for ' . $exam->name . ' and use that.'];
    }

    $rows = $book->getActiveSheet()->toArray(null, true, false, false);
    // The heading row is the one starting "Learner no" (title lines sit above it).
    $at = 0;
    foreach (array_slice($rows, 0, 12, true) as $i => $r) {
      if (strtolower(trim((string) ($r[0] ?? ''))) === 'learner no') {
        $at = $i;
        break;
      }
    }
    $rows = array_slice($rows, $at);
    if (count($rows) < 2) {
      return ['error' => 'The sheet is empty.'];
    }

    // Columns: by the hidden id row when it's there, else by heading text.
    $head = $rows[0];
    $idRow = (trim((string) ($rows[1][0] ?? '')) === '#subject ids') ? $rows[1] : null;
    $cols = [];
    foreach ($head as $c => $label) {
      if ($c < 2) {
        continue;
      }
      $sid = $idRow ? (int) ($idRow[$c] ?? 0) : 0;
      if (!$sid) {
        $label = strtoupper(trim((string) $label));
        $sid = (int) ($subjects->first(fn($s) => $label !== '' && in_array($label, [
          strtoupper(trim(($s->code ? $s->code . ' ' : '') . $s->name)), strtoupper($s->name), strtoupper((string) $s->code),
        ], true))?->id ?? 0);
      }
      if ($sid && $subjects->has($sid)) {
        $cols[$c] = $sid;
      }
    }
    if (!$cols) {
      return ['error' => "No subject columns matched this exam. Download the sheet again and fill that one in."];
    }

    $outOf = [];
    foreach ($cols as $sid) {
      $outOf[$sid] = Result::outOf($exam, $sid);
    }

    $marks = [];
    $problems = [];
    $unknown = 0;
    $count = 0;
    $learners = [];
    foreach (array_slice($rows, $idRow ? 2 : 1) as $r) {
      $code = strtoupper(trim((string) ($r[0] ?? '')));
      $filled = array_filter(array_intersect_key($r, $cols), fn($v) => $v !== null && trim((string) $v) !== '');
      if ($code === '' || !$filled) {
        continue;
      }
      $st = $byCode[$code] ?? null;
      if (!$st) {
        $unknown++;
        continue;
      }
      foreach ($filled as $c => $v) {
        $sid = $cols[$c];
        $subject = $subjects[$sid]->name;
        if (!EnrolmentService::takes($map, (int) $st->id, $sid)) {
          $problems[] = "{$names[$st->id]} doesn't take {$subject}; that mark was skipped.";
          continue;
        }
        $v = trim((string) $v);
        if (!is_numeric($v) || (float) $v < 0 || (float) $v > $outOf[$sid]) {
          $problems[] = "{$names[$st->id]}, {$subject}: \"{$v}\" isn't a mark from 0 to " . rtrim(rtrim(number_format($outOf[$sid], 2), '0'), '.') . '.';
          continue;
        }
        $marks[$sid][] = ['student_id' => (int) $st->id, 'score' => round((float) $v, 2), 'remarks' => null];
        $learners[$st->id] = true;
        $count++;
      }
    }
    if ($unknown) {
      $problems[] = "{$unknown} " . ($unknown === 1 ? 'row has a learner number' : 'rows have learner numbers') . " not in {$class->name}; skipped.";
    }

    return [
      'marks' => $marks,
      'count' => $count,
      'learners' => count($learners),
      'subjects' => collect(array_keys($marks))->map(fn($sid) => ['name' => $subjects[$sid]->name, 'marks' => count($marks[$sid])])->values()->all(),
      'problems' => $problems,
    ];
  }

  /** Save what read() found; then refresh summaries and positions. */
  public function save(Exam $exam, Classes $class, array $marks, int $schoolId): array
  {
    $saved = 0;
    $errors = [];
    $students = [];
    foreach ($marks as $sid => $list) {
      $out = Result::bulkSave((int) $exam->id, (int) $class->id, (int) $sid, $list, $schoolId);
      $saved += (int) ($out['saved'] ?? 0);
      $errors = array_merge($errors, $out['errors'] ?? []);
      foreach ($list as $m) {
        $students[$m['student_id']] = true;
      }
    }
    foreach (array_keys($students) as $studentId) {
      ResultSummary::calculateForStudent((int) $exam->id, (int) $studentId, $schoolId);
    }
    ResultSummary::calculateClassRankings((int) $exam->id, (int) $class->id);

    return ['saved' => $saved, 'errors' => $errors];
  }
}
