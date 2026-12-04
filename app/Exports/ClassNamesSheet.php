<?php
//namespace App\Exports;

namespace App\Exports;

use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClassNamesSheet implements WithTitle, WithHeadings, FromCollection
{
  protected $classNames;

  public function __construct($classNames)
  {
    $this->classNames = $classNames;
  }

  public function title(): string
  {
    return 'Class Names';
  }

  public function headings(): array
  {
    return ['Class Name'];
  }

  public function collection()
  {
    $normalizedNames = collect($this->classNames)->map(function ($name) {
      return Str::lower(trim($name));
    });

    $uniqueNames = $normalizedNames->unique();

    return $uniqueNames->map(function ($name) {
      return [$name];
    });
  }
}
