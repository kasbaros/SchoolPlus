<?php
//namespace App\Exports;

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClassLevelsSheet implements WithTitle, WithHeadings, FromCollection
{
  protected $classLevels;

  public function __construct($classLevels)
  {
    $this->classLevels = $classLevels;
  }

  public function title(): string
  {
    return 'Class Levels';
  }

  public function headings(): array
  {
    return ['Class Level'];
  }

  public function collection()
  {
    return collect($this->classLevels)->map(function ($level) {
      return [$level];
    });
  }
}
