<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;


class FeesExport implements FromCollection, WithHeadings
{

  protected $data;

  public function __construct($data)
  {
    $this->data = $data;
  }

  public function collection(): Collection
  {
    return collect($this->data);
  }

  public function headings(): array
  {
    return [
      'Student Code',
      'First Name',
      'Surname',
      'Class',
      'Balance',
      'Amount Paid',
      'Date'
    ];
  }
}
