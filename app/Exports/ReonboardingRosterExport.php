<?php

namespace App\Exports;

use App\Services\term\ReonboardingRosterService;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Writes the re-onboarding class list as a workbook the school fills in:
 * Read me, Students (pre-filled suggestions), New students, and hidden Lists
 * that feed the dropdowns. Column positions are part of the import contract.
 */
class ReonboardingRosterExport
{
  public const STUDENT_COLUMNS = [
    'A' => 'Record ID',
    'B' => 'Student code',
    'C' => 'Name',
    'D' => 'Gender',
    'E' => 'Section then',
    'F' => 'Class then',
    'G' => 'Balance on record',
    'H' => 'Why this suggestion',
    'I' => 'Status',
    'J' => 'Class',
    'K' => 'Section',
    'L' => 'Balance now',
    'M' => 'Comment',
  ];

  public const NEW_STUDENT_COLUMNS = [
    'A' => 'Surname',
    'B' => 'First name',
    'C' => 'Other names',
    'D' => 'Gender',
    'E' => 'Class',
    'F' => 'Section',
    'G' => 'Balance now',
    'H' => 'Parent / guardian',
    'I' => 'Contact',
  ];

  private const FILL_IN = 'FFF6D6';   // columns the school fills in
  private const CHECK = 'FFD9B3';     // a decision the school must make
  private const HEADER = '1F2937';
  private const MUTED = '6B7280';

  public function __construct(private array $data)
  {
  }

  public function save(string $path): string
  {
    $book = new Spreadsheet();
    $book->getProperties()->setTitle('Re-onboarding class list')->setCreator('SchoolPlus');

    $this->readMe($book->getActiveSheet());
    $this->students($book->createSheet());
    $this->newStudents($book->createSheet());
    $this->lists($book->createSheet());

    $book->setActiveSheetIndex(1);
    if (!is_dir(dirname($path))) {
      mkdir(dirname($path), 0775, true);
    }
    (new Xlsx($book))->save($path);

    return $path;
  }

  private function readMe(Worksheet $sheet): void
  {
    $d = $this->data;
    $rows = collect($d['rows']);
    $staying = $rows->where('suggested_status', ReonboardingRosterService::STATUS_STAYING)->count();
    $completed = $rows->where('suggested_status', ReonboardingRosterService::STATUS_COMPLETED)->count();
    $check = $rows->whereNull('suggested_status')->count();

    $sheet->setTitle('Read me');
    $lines = [
      ["Re-onboarding class list: {$d['school']->name}"],
      [],
      ["The school last used the system in {$d['last_label']} and comes back in {$d['resume_label']}."],
      ["Students, classes and balances have changed since then, so the system needs a current list before it bills anyone."],
      [],
      ['What to do'],
      ['1. On the Students sheet, check the Status and Class for every student. We filled in a suggestion for each.'],
      ['   Staying = still at the school.  Left = left before completing.  Completed = finished their last class here.'],
      ['2. Orange cells need a decision: whether the student continued, or which stream they are in now.'],
      ['3. Correct the Section if a student changed between day and boarding.'],
      ["4. Fill in Balance now for every student who is staying: everything they owe for {$d['resume_label']}, INCLUDING {$d['resume_label']} fees."],
      ["   This is the balance their statement will show. Do not add {$d['resume_label']} fees to it again: the system already counts them in it."],
      ['   Write a credit (money paid ahead, beyond these fees) as a negative number. Write 0 if they owe nothing.'],
      ['5. Add students who joined since then on the New students sheet.'],
      ['6. Do not change the Record ID or Student code columns. Return the file to SchoolPlus to import.'],
      [],
      ['How we suggested classes'],
      ["Each student moves up one class per year away ({$d['years']} " . ($d['years'] === 1 ? 'year' : 'years') . "), keeping their stream where the school has it."],
      ['A student who would have finished P7, S4 or S6 in that time is marked Completed, unless the school runs the next stage.'],
      [],
      ['Summary'],
      ['Students on record', $rows->count()],
      ['Suggested staying', $staying],
      ['Suggested completed', $completed],
      ['Need a decision', $check],
      [],
      ["Balance on record is the system's last balance: fees billed for {$d['last_label']}, minus payments recorded in the system. Payments made outside the system are not in it."],
    ];
    $sheet->fromArray($lines, null, 'A1');

    $sheet->getColumnDimension('A')->setWidth(110);
    $sheet->getColumnDimension('B')->setWidth(12);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15);
    foreach (['A6', 'A16', 'A20'] as $cell) {
      $sheet->getStyle($cell)->getFont()->setBold(true)->setSize(12);
    }
    $sheet->getStyle('A9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::CHECK);
    $sheet->getStyle('A26')->getFont()->setItalic(true)->getColor()->setRGB(self::MUTED);
    $sheet->getStyle('A26')->getAlignment()->setWrapText(true);
  }

  private function students(Worksheet $sheet): void
  {
    $d = $this->data;
    $sheet->setTitle('Students');

    $headers = self::STUDENT_COLUMNS;
    $headers['E'] = "Section in {$d['last_label']}";
    $headers['F'] = "Class in {$d['last_label']}";
    $headers['I'] = "Status in {$d['resume_label']}";
    $headers['J'] = "Class in {$d['resume_label']}";
    $headers['K'] = "Section in {$d['resume_label']}";
    $headers['L'] = "Balance now, incl. {$d['resume_label']} fees";
    $sheet->fromArray([array_values($headers)], null, 'A1');

    $r = 2;
    foreach ($d['rows'] as $row) {
      $sheet->fromArray([[
        $row['id'],
        $row['code'],
        $row['name'],
        $row['gender'],
        $row['section'],
        $row['class_then'],
        $row['balance_on_record'],
        $row['note'],
        $row['suggested_status'],
        $row['suggested_class'],
        $row['suggested_status'] === ReonboardingRosterService::STATUS_COMPLETED ? null : $row['section'],
        null,
        null,
      ]], null, "A{$r}");
      $sheet->setCellValueExplicit("B{$r}", (string) $row['code'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

      $r++;
    }
    $last = max(2, $r - 1);

    $this->header($sheet, 'A1:M1');
    $sheet->getStyle('I1:L1')->getFill()->getStartColor()->setRGB('92400E');
    $sheet->getStyle("I2:M{$last}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::FILL_IN);
    foreach ($d['rows'] as $i => $row) {
      $n = $i + 2;
      if ($row['suggested_status'] === null) {
        $sheet->getStyle("I{$n}:J{$n}")->getFill()->getStartColor()->setRGB(self::CHECK);
      } elseif ($row['suggested_status'] === ReonboardingRosterService::STATUS_STAYING && $row['suggested_class'] === null) {
        $sheet->getStyle("J{$n}")->getFill()->getStartColor()->setRGB(self::CHECK);
      }
    }
    $sheet->getStyle("A2:A{$last}")->getFont()->getColor()->setRGB(self::MUTED);
    $sheet->getStyle("G2:G{$last}")->getNumberFormat()->setFormatCode('#,##0');
    $sheet->getStyle("L2:L{$last}")->getNumberFormat()->setFormatCode('#,##0;-#,##0');
    $sheet->getStyle("H2:H{$last}")->getFont()->getColor()->setRGB(self::MUTED);

    foreach (['A' => 10, 'B' => 14, 'C' => 32, 'D' => 8, 'E' => 12, 'F' => 13, 'G' => 15, 'H' => 44, 'I' => 14, 'J' => 13, 'K' => 12, 'L' => 15, 'M' => 30] as $col => $w) {
      $sheet->getColumnDimension($col)->setWidth($w);
    }
    $sheet->freezePane('D2');
    $sheet->setAutoFilter("A1:M{$last}");

    $this->dropdown($sheet, "I2:I{$last}", "Lists!\$A\$2:\$A\$4", 'Pick Staying, Left or Completed.');
    $this->dropdown($sheet, "J2:J{$last}", $this->classRange(), 'Pick a class from the list.');
    $this->dropdown($sheet, "K2:K{$last}", "Lists!\$C\$2:\$C\$3", 'Pick Day or Boarding.');
  }

  private function newStudents(Worksheet $sheet): void
  {
    $sheet->setTitle('New students');
    $headers = self::NEW_STUDENT_COLUMNS;
    $headers['E'] = "Class in {$this->data['resume_label']}";
    $headers['G'] = "Balance now, incl. {$this->data['resume_label']} fees";
    $sheet->fromArray([array_values($headers)], null, 'A1');
    $this->header($sheet, 'A1:I1');
    $sheet->getStyle('A2:I500')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::FILL_IN);
    $sheet->getStyle('G2:G500')->getNumberFormat()->setFormatCode('#,##0;-#,##0');
    foreach (['A' => 18, 'B' => 18, 'C' => 18, 'D' => 8, 'E' => 18, 'F' => 12, 'G' => 15, 'H' => 26, 'I' => 16] as $col => $w) {
      $sheet->getColumnDimension($col)->setWidth($w);
    }
    $sheet->freezePane('A2');
    $this->dropdown($sheet, 'D2:D500', '"M,F"', 'M or F.');
    $this->dropdown($sheet, 'E2:E500', $this->classRange(), 'Pick a class from the list.');
    $this->dropdown($sheet, 'F2:F500', "Lists!\$C\$2:\$C\$3", 'Pick Day or Boarding.');
  }

  private function lists(Worksheet $sheet): void
  {
    $sheet->setTitle('Lists');
    $sheet->setCellValue('A1', 'Status');
    $sheet->setCellValue('B1', 'Class');
    $sheet->setCellValue('C1', 'Section');
    foreach (ReonboardingRosterService::STATUSES as $i => $status) {
      $sheet->setCellValue('A' . ($i + 2), $status);
    }
    foreach ($this->data['class_labels'] as $i => $label) {
      $sheet->setCellValue('B' . ($i + 2), $label);
    }
    $sheet->setCellValue('C2', 'Day');
    $sheet->setCellValue('C3', 'Boarding');
    $sheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
  }

  private function classRange(): string
  {
    $end = max(2, count($this->data['class_labels']) + 1);
    return "Lists!\$B\$2:\$B\${$end}";
  }

  private function header(Worksheet $sheet, string $range): void
  {
    $style = $sheet->getStyle($range);
    $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER);
    $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    $sheet->getRowDimension(1)->setRowHeight(32);
  }

  private function dropdown(Worksheet $sheet, string $range, string $source, string $prompt): void
  {
    $v = new DataValidation();
    $v->setType(DataValidation::TYPE_LIST)
      ->setErrorStyle(DataValidation::STYLE_STOP)
      ->setAllowBlank(true)
      ->setShowErrorMessage(true)
      ->setShowInputMessage(true)
      ->setErrorTitle('Not in the list')
      ->setError($prompt)
      ->setPrompt($prompt)
      ->setFormula1($source);
    $sheet->setDataValidation($range, $v);
  }
}
