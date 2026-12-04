<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

class TermFactory extends Factory
{
  protected $model = Term::class;

  public function definition()
  {
    $startDate = $this->faker->dateTimeBetween('-6 months', 'now');
    $endDate = $this->faker->dateTimeBetween($startDate, '+6 months');

    // Generate a consistent academic year
    $year = $this->faker->numberBetween(2020, 2025);

    return [
      'school_id' => School::factory(),
      'start_date' => $startDate,
      'end_date' => $endDate,
      'is_current' => $this->faker->boolean(30), // 30% chance of being current
      'type' => $this->faker->randomElement(['First Term', 'Second Term', 'Third Term']),
      'academic_year' => $year . '/' . ($year + 1),
    ];
  }

  // State for current term
  public function current()
  {
    return $this->state(function (array $attributes) {
      return [
        'is_current' => true,
      ];
    });
  }

  // State for historical terms (bypasses validation)
  public function historical()
  {
    return $this->state(function (array $attributes) {
      $startDate = $this->faker->dateTimeBetween('-2 years', '-1 month');
      $endDate = $this->faker->dateTimeBetween($startDate, 'now');

      return [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'is_current' => false,
      ];
    });
  }
}
