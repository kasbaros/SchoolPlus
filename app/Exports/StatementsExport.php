<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class StatementsExport implements FromView
{
  protected $student;
  protected $statements;

  public function __construct($student, $statements)
  {
    $this->student = $student;
    $this->statements = $statements;
  }

  public function view(): View
  {
    return view('exports.statement', [
      'student' => $this->student,
      'statements' => $this->statements,
    ]);
  }
}
