<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsExport implements FromCollection, WithHeadings
{
  protected $filters;

  public function __construct(array $filters)
  {
    $this->filters = $filters;
  }

  public function headings(): array
  {
    return [
      'Student Code', 'First Name', 'Surname', 'Other Names', 'Class', 'Gender'
    ];
  }

  public function collection(): Collection
  {
    $query = Student::query()->with('class');

    if (isset($this->filters['class_id']) && $this->filters['class_id'] != '') {
      $query->where('class_id', $this->filters['class_id']);
    }

    if (isset($this->filters['gender']) && $this->filters['gender'] != '') {
      $query->where('gender', $this->filters['gender']);
    }

    return $query->get()->map(function ($student) {
      return [
        'student_code' => $student->student_code ?: $student->legacy_code,
        'first_name' => $student->first_name,
        'surname' => $student->surname,
        'other_names' => $student->other_names,
        'class' => isset($student->class) ? $student->class->level_name . ' - ' . $student->class->name : 'N/A',
        'gender' => $student->gender,
      ];
    });
  }
}
