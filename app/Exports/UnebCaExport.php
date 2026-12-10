<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * A UCE cohort's school-based assessment as a workbook: a read-me, a summary
 * per learner, one sheet per subject (each CA term's activity-of-integration
 * % and topic average, then the CA over all terms), the projects, and a list
 * of what is missing. Takes UnebCaService::gather() output.
 *
 * The layout is SchoolPlus's own: UNEB hasn't published its portal format.
 */
class UnebCaExport
{
  private const PCT = '0.0;-0.0;""';

  public function __construct(private array $data)
  {
  }

  public function write(string $target): void
  {
    $book = new Spreadsheet();
    $this->readMe($book->getActiveSheet());
    $this->summary($book->createSheet());
    foreach ($this->data['subjects'] as $subject) {
      $this->subject($book->createSheet(), $subject);
    }
    $this->projects($book->createSheet());
    $this->gaps($book->createSheet());
    $book->setActiveSheetIndex(1);
    (new Xlsx($book))->save($target);
  }

  private function head(Worksheet $s, int $row, array $cols): void
  {
    $s->fromArray($cols, null, 'A' . $row);
    $last = Coordinate::stringFromColumnIndex(count($cols));
    $st = $s->getStyle("A{$row}:{$last}{$row}");
    $st->getFont()->setBold(true);
    $st->getAlignment()->setWrapText(true)->setVertical('center');
    $st->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF0F4');
    $s->freezePane('E' . ($row + 1));
  }

  private function title(Worksheet $s, string $title): int
  {
    $d = $this->data;
    $s->setCellValue('A1', $d['school']->name . ' — ' . $title);
    $s->setCellValue('A2', ($d['class']->display_name ?? $d['class']->name) . ' · UCE cohort that started S3 in ' . $d['cohort']);
    $s->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    $s->getStyle('A2')->getFont()->setItalic(true);
    return 4;
  }

  private function learnerCells(array $row): array
  {
    $st = $row['student'];
    return [$st->student_code, $st->LIN, $row['name'], $st->gender];
  }

  private function widths(Worksheet $s, int $cols): void
  {
    $s->getColumnDimension('A')->setWidth(12);
    $s->getColumnDimension('B')->setWidth(16);
    $s->getColumnDimension('C')->setWidth(30);
    $s->getColumnDimension('D')->setWidth(7);
    for ($i = 5; $i <= $cols; $i++) {
      $s->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(11);
    }
  }

  private function readMe(Worksheet $s): void
  {
    $s->setTitle('Read me');
    $d = $this->data;
    $lines = [
      [$d['school']->name . ' — UCE school-based assessment'],
      [($d['class']->display_name ?? $d['class']->name) . ', the cohort that started S3 in ' . $d['cohort'] . '. Prepared ' . now()->format('j M Y H:i') . '.'],
      [],
      ['What is in this workbook'],
      ['Summary: one row per learner, with how many subjects have complete CA and the project achievement.'],
      ['One sheet per subject: for each CA term (S3 terms 1–3, S4 terms 1–2), the activity-of-integration mark as a % and the topic score average (1–3), then the CA across all terms as a % and out of ' . rtrim(rtrim(number_format($d['caWeight'], 1), '0'), '.') . '.'],
      ['Projects: each learner\'s integrated project with its phase scores and achievement.'],
      ['Gaps: every CA term already started with no score, and every learner without a scored project.'],
      ['Likely UCE result (Summary): Result 2 if a compulsory subject is missing, there are fewer than 8 subjects, or CA/project scores are missing; Result 3 if every subject is at E; Result 1 if at least one subject is at D or better. Subject levels blend CA with the latest end-of-term assessment or mock (20/80). This is an early warning, not UNEB\'s grade.'],
      [],
      ['How the CA is worked out'],
      ['A term\'s CA = the average of its activity-of-integration % and its topic average turned into a % (average ÷ 3 × 100), whichever exist.'],
      ['The subject\'s CA = the average of the terms that have a score.'],
      [],
      ['Before you upload'],
      ['UNEB has not published its portal layout, so this is SchoolPlus\'s own layout. Copy the figures into the UNEB portal or its offline capture tool, using the scale UNEB asks for.'],
      ['UNEB does not grade a candidate without CA and project scores. Clear the Gaps sheet first.'],
      ['Learner identification numbers (LIN) come from the learner records; fill in any that are blank.'],
    ];
    $s->fromArray($lines, null, 'A1');
    $s->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    foreach ([4, 11, 15] as $r) {
      $s->getStyle("A{$r}")->getFont()->setBold(true);
    }
    $s->getColumnDimension('A')->setWidth(130);
    $s->getStyle('A1:A20')->getAlignment()->setWrapText(true);
  }

  private function summary(Worksheet $s): void
  {
    $s->setTitle('Summary');
    $row = $this->title($s, 'UCE school-based assessment summary');
    $cols = ['Learner no.', 'LIN', 'Name', 'Sex', 'Subjects', 'CA complete', 'Project %', 'Ready', 'Likely UCE result', 'Why', 'Also note'];
    $this->head($s, $row, $cols);
    foreach ($this->data['rows'] as $r) {
      $row++;
      $subjects = count($r['subjects']);
      $projectOk = $r['project']?->achievement !== null;
      $s->fromArray(array_merge($this->learnerCells($r), [
        $subjects,
        $r['complete'] . ' of ' . $subjects,
        $projectOk ? (float) $r['project']->achievement : null,
        ($r['complete'] === $subjects && $projectOk) ? 'Yes' : 'No',
        $r['check']['label'] ?? '',
        implode('; ', $r['check']['reasons'] ?? []),
        implode('; ', $r['check']['warnings'] ?? []),
      ]), null, 'A' . $row, true);
      if (!$projectOk || $r['complete'] < $subjects) {
        $s->getStyle("H{$row}")->getFont()->getColor()->setRGB('B42318');
      }
    }
    $s->getStyle('G5:G' . max(5, $row))->getNumberFormat()->setFormatCode(self::PCT);
    $this->widths($s, count($cols));
    $s->getColumnDimension('I')->setWidth(22);
    $s->getColumnDimension('J')->setWidth(50);
    $s->getColumnDimension('K')->setWidth(50);
  }

  private function subject(Worksheet $s, $subject): void
  {
    $s->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $subject->code ? "{$subject->code} {$subject->name}" : $subject->name), 0, 31));
    $row = $this->title($s, $subject->name . ' continuous assessment');
    $w = rtrim(rtrim(number_format($this->data['caWeight'], 1), '0'), '.');
    $cols = ['Learner no.', 'LIN', 'Name', 'Sex'];
    foreach ($this->data['terms'] as $label => $t) {
      $cols[] = "{$label} AOI %";
      $cols[] = "{$label} topics (1–3)";
    }
    $cols[] = 'CA %';
    $cols[] = "CA /{$w}";
    $cols[] = 'Latest exam %';
    $cols[] = 'Likely level';
    $cols[] = 'Missing';
    $this->head($s, $row, $cols);
    $s->getRowDimension($row)->setRowHeight(32);

    foreach ($this->data['rows'] as $r) {
      $entry = $r['subjects'][$subject->id] ?? null;
      if (!$entry) {
        continue;
      }
      $row++;
      $cells = $this->learnerCells($r);
      foreach ($entry['terms'] as $t) {
        $cells[] = $t['aoi'] !== null ? round($t['aoi'], 1) : null;
        $cells[] = $t['topics'] !== null ? round($t['topics'], 2) : null;
      }
      $cells[] = $entry['ca_pct'] !== null ? round($entry['ca_pct'], 1) : null;
      $cells[] = $entry['ca_out_of'] !== null ? round($entry['ca_out_of'], 1) : null;
      $cells[] = isset($entry['exam_pct']) ? round($entry['exam_pct'], 1) : null;
      $cells[] = $entry['likely_level']['grade'] ?? null;
      $cells[] = implode(', ', $entry['missing']);
      $s->fromArray($cells, null, 'A' . $row, true);
    }
    $this->widths($s, count($cols));
    $s->getColumnDimension(Coordinate::stringFromColumnIndex(count($cols)))->setWidth(30);
  }

  private function projects(Worksheet $s): void
  {
    $s->setTitle('Projects');
    $row = $this->title($s, 'UCE projects');
    $phases = config('assessment.o_level.project.phases');
    $cols = array_merge(['Learner no.', 'LIN', 'Name', 'Sex', 'Theme', 'Title', 'Group'], array_values($phases), ['Achievement %', 'Stage']);
    $this->head($s, $row, $cols);
    $stages = config('assessment.o_level.project.stages');
    foreach ($this->data['rows'] as $r) {
      $row++;
      $p = $r['project'];
      $cells = array_merge($this->learnerCells($r), [$p?->theme, $p?->title, $p?->group_name]);
      foreach (array_keys($phases) as $key) {
        $cells[] = $p?->phase_scores[$key] ?? null;
      }
      $cells[] = $p?->achievement !== null ? (float) $p->achievement : null;
      $cells[] = $stages[$p?->stage ?? 'not_started'] ?? '';
      $s->fromArray($cells, null, 'A' . $row, true);
    }
    $this->widths($s, count($cols));
    $s->getColumnDimension('E')->setWidth(34);
    $s->getColumnDimension('F')->setWidth(34);
  }

  private function gaps(Worksheet $s): void
  {
    $s->setTitle('Gaps');
    $row = $this->title($s, 'What is still missing');
    $this->head($s, $row, ['Learner no.', 'Name', 'Subject', 'Missing']);
    $s->freezePane('A' . ($row + 1));
    if (!$this->data['gaps']) {
      $s->setCellValue('A' . ($row + 1), 'Nothing missing.');
    }
    foreach ($this->data['gaps'] as $g) {
      $row++;
      $s->fromArray([$g['code'], $g['learner'], $g['subject'], $g['what']], null, 'A' . $row);
    }
    $s->getColumnDimension('A')->setWidth(12);
    $s->getColumnDimension('B')->setWidth(30);
    $s->getColumnDimension('C')->setWidth(26);
    $s->getColumnDimension('D')->setWidth(40);
  }
}
