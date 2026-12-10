<?php

namespace App\Exports;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * The general ledger as a workbook: a Summary sheet (one row per account) and a
 * Detail sheet (every line of every account, each with its opening and closing).
 * Takes LedgerService::detail() output.
 */
class GeneralLedgerExport
{
  private const MONEY = '#,##0;-#,##0;"-"';

  public function __construct(private array $gl, private ?string $from, private string $to, private string $school = '')
  {
  }

  public function write(string $target): void
  {
    $book = new Spreadsheet();
    $this->summary($book->getActiveSheet());
    $this->detail($book->createSheet());
    $book->setActiveSheetIndex(0);
    (new Xlsx($book))->save($target);
  }

  private function period(): string
  {
    return ($this->from ? Carbon::parse($this->from)->format('d M Y') . ' to ' : 'Up to ') . Carbon::parse($this->to)->format('d M Y');
  }

  private function title(Worksheet $s, string $title): int
  {
    $s->setCellValue('A1', trim($this->school . ' — ' . $title, ' —'));
    $s->setCellValue('A2', $this->period() . '. Balances are shown the way each account normally runs.');
    $s->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    $s->getStyle('A2')->getFont()->setItalic(true);

    return 4;
  }

  private function header(Worksheet $s, int $row, array $cols): void
  {
    $s->fromArray($cols, null, 'A' . $row);
    $last = chr(ord('A') + count($cols) - 1);
    $st = $s->getStyle("A{$row}:{$last}{$row}");
    $st->getFont()->setBold(true);
    $st->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF0F4');
  }

  private function summary(Worksheet $s): void
  {
    $s->setTitle('Summary');
    $row = $this->title($s, 'General ledger summary');
    $this->header($s, $row, ['Code', 'Account', 'Type', 'Opening', 'Debits', 'Credits', 'Closing']);
    $row++;
    foreach ($this->gl['groups'] as $g) {
      foreach ($g['rows'] as $r) {
        $isParent = ($r['kind'] ?? 'account') === 'parent';
        $name = ($r['depth'] ?? 0) ? '    ' . $r['account']->name : $r['account']->name;
        $s->fromArray([$r['account']->code, $name, $g['label'], $r['opening'], $r['debits'], $r['credits'], $r['closing']], null, 'A' . $row);
        $s->getCell('A' . $row)->setValueExplicit((string) $r['account']->code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        if ($isParent) $s->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
        $row++;
      }
    }
    $t = $this->gl['totals'];
    $s->fromArray(['', 'Period totals', '', null, $t['debits'], $t['credits'], null], null, 'A' . $row);
    $s->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
    $row++;
    $s->fromArray(['', 'Closing, debit side / credit side', '', null, $t['close_dr'], $t['close_cr'], null], null, 'A' . $row);
    $s->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
    $s->getStyle("D5:G{$row}")->getNumberFormat()->setFormatCode(self::MONEY);
    foreach (['A' => 9, 'B' => 38, 'C' => 13, 'D' => 16, 'E' => 16, 'F' => 16, 'G' => 16] as $c => $w) $s->getColumnDimension($c)->setWidth($w);
    $s->freezePane('A5');
  }

  private function detail(Worksheet $s): void
  {
    $s->setTitle('Detail');
    $row = $this->title($s, 'General ledger');
    $this->header($s, $row, ['Code', 'Account', 'Date', 'Entry', 'Description', 'Student', 'Reference', 'Debit', 'Credit', 'Balance']);
    $row++;
    $out = [];
    $bold = [];
    foreach ($this->gl['groups'] as $g) {
      foreach ($g['rows'] as $r) {
        if (($r['kind'] ?? 'account') !== 'account') continue;
        $a = $r['account'];
        $bold[] = $row + count($out);
        $out[] = [$a->code, $a->name, null, null, 'Opening balance', null, null, null, null, $r['opening']];
        foreach ($r['items'] as $l) {
          $out[] = [
            $a->code, $a->name, Carbon::parse($l->entry_date)->format('Y-m-d'), $l->entry_no,
            $l->line_memo ?: $l->memo, $l->student_name ?: null, $l->reference,
            (float) $l->debit ?: null, (float) $l->credit ?: null, $l->balance,
          ];
        }
        $bold[] = $row + count($out);
        $out[] = [$a->code, $a->name, null, null, 'Closing balance', null, null, $r['debits'], $r['credits'], $r['closing']];
      }
    }
    if ($out) {
      $s->fromArray($out, null, 'A' . $row, true);
      $last = $row + count($out) - 1;
      $s->getStyle("H{$row}:J{$last}")->getNumberFormat()->setFormatCode(self::MONEY);
      foreach ($bold as $b) $s->getStyle("A{$b}:J{$b}")->getFont()->setBold(true);
    }
    foreach (['A' => 9, 'B' => 30, 'C' => 12, 'D' => 12, 'E' => 48, 'F' => 26, 'G' => 22, 'H' => 15, 'I' => 15, 'J' => 16] as $c => $w) $s->getColumnDimension($c)->setWidth($w);
    $s->freezePane('A5');
  }
}
