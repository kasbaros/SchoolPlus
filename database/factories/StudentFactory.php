<?php

namespace Database\Factories;

use App\Models\Classes;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
  protected $model = Student::class;

  public function definition()
  {
    return [
      'school_id' => School::factory(),
      'class_id' => Classes::factory(),
      'student_code' => $this->faker->unique()->numerify('STD#####'),
      'first_name' => $this->faker->firstName,
      'surname' => $this->faker->lastName,
      'other_names' => $this->faker->optional()->firstName,
    ];
  }
}
