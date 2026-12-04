<?php
////namespace App\Exports;
//namespace App\Exports;

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentDataSheet implements WithTitle, WithCustomStartCell, WithEvents, WithHeadings
{
  protected $classNames;
  protected $classLevels;

  public function __construct($classNames, $classLevels)
  {
    $this->classNames = $classNames;
    $this->classLevels = $classLevels;
  }

  public function registerEvents(): array
  {
    return [
      AfterSheet::class => function (AfterSheet $event) {

        $sheet = $event->sheet->getDelegate();

        $dropDownClassName = $sheet->getCell("B2")->getDataValidation();
        $dropDownClassName->setType(DataValidation::TYPE_LIST);
        $dropDownClassName->setErrorStyle(DataValidation::STYLE_STOP);
        $dropDownClassName->setAllowBlank(false);
        $dropDownClassName->setShowInputMessage(true);
        $dropDownClassName->setShowErrorMessage(true);
        $dropDownClassName->setErrorTitle('Invalid input');
        $dropDownClassName->setError('Value is not in list.');
        $dropDownClassName->setFormula1('\'Class Names\'!$A$2:$A$100');

        $dropDownClassLevel = $sheet->getCell("C2")->getDataValidation();
        $dropDownClassLevel->setType(DataValidation::TYPE_LIST);
        $dropDownClassLevel->setErrorStyle(DataValidation::STYLE_STOP);
        $dropDownClassLevel->setAllowBlank(false);
        $dropDownClassLevel->setShowInputMessage(true);
        $dropDownClassLevel->setShowErrorMessage(true);
        $dropDownClassLevel->setErrorTitle('Invalid input');
        $dropDownClassLevel->setError('Value is not in list.');
        $dropDownClassLevel->setFormula1('\'Class Levels\'!$A$2:$A$100');

        for ($row = 2; $row <= 100; $row++) {
          $sheet->getCell("B$row")->setDataValidation(clone $dropDownClassName);
          $sheet->getCell("C$row")->setDataValidation(clone $dropDownClassLevel);
        }
      },
    ];
  }

  public function title(): string
  {
    return 'Student Data';
  }

  public function startCell(): string
  {
    return 'A1';
  }

  public function headings(): array
  {
    return [
      'Class Name', 'Class Level', 'First Name', 'Surname', 'Other Names'
    ];
  }
}
