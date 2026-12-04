<?php

namespace Database\Factories;

use App\Models\Classes;
use App\Models\FeesStructure;
use App\Models\School;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeesStructureFactory extends Factory
{
  protected $model = FeesStructure::class;

  public function definition()
  {
    return [
      'school_id' => School::factory(),
      'term_id' => Term::factory(),
      'class_level' => $this->faker->numberBetween(1, 3),
      'amount' => $this->faker->numberBetween(50000, 200000),
      'year' => now()->year,
      'scholar_type' => $this->faker->randomElement(['day', 'boarding']),
    ];
  }
}
