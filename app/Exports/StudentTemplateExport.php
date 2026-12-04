<?php

namespace App\Exports;

use App\Models\Classes;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentTemplateExport implements WithMultipleSheets
{
  protected $classNames;
  protected $classLevels;

  public function __construct($classData)
  {
    $this->classNames = $classData->pluck('name')->unique();
    $this->classLevels = $classData->pluck('level')->unique()->map(function ($level) {
      return (new Classes(['level' => $level]))->level_name;
    });
  }

  public function sheets(): array
  {
    return [
      new StudentDataSheet($this->classNames, $this->classLevels),
      new ClassNamesSheet($this->classNames),
      new ClassLevelsSheet($this->classLevels),
    ];
  }
}
