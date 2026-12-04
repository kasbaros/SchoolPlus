<?php

namespace App\Exports;

use App\Models\Student;
use App\Models\Fees;
use App\Models\FeesStructure;
use App\Models\Classes;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsFeesExport implements FromCollection, WithHeadings
{
  protected $studentIds;

  public function __construct(array $studentIds)
  {
    $this->studentIds = $studentIds;
  }



  public function collection()
  {
    $students = Student::whereIn('id', $this->studentIds)->get();

    return $students->map(function ($student) {
      $class = Classes::find($student->class_id);
      $feeStructure = FeesStructure::where('class_id', $student->class_id)->first();
      $totalFees = $feeStructure ? $feeStructure->amount : 0;
      $paidAmount = Fees::where('student_id', $student->id)->sum('amount_paid');
      $dueAmount = $totalFees - $paidAmount;

      return [
        'student_code' => $student->student_code ?: $student->legacy_code,
        'name' => "{$student->first_name} {$student->surname} {$student->other_names}",
        'class_name' => $class ? $class->name : 'N/A',
        'level' => $class ? $class->level : 'N/A',
        'stream' => $student->stream,
        'total_fees' => $totalFees,
        'paid_amount' => $paidAmount,
        'due_amount' => $dueAmount,
      ];
    });
  }



  public function headings(): array
  {
    return [
      'Student Code',
      'Name',
      'Class Name',
      'Level',
      'Stream',
      'Total Fees',
      'Paid Amount',
      'Due Amount',
    ];
  }
}
