<?php

namespace Database\Factories;

use App\Models\Classes;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClassesFactory extends Factory
{
  protected $model = Classes::class;

  public function definition()
  {
    $levels = [
      'Primary' => 1,
      'Secondary' => 2,
      'High' => 3,
    ];

    return [
      'school_id' => School::factory(),
      'name' => $this->faker->word,
      'level' => $levels[$this->faker->randomElement(array_keys($levels))],
      'order' => $this->faker->numberBetween(1, 20),
    ];
  }
}
