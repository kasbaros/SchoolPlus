<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolFactory extends Factory
{
  protected $model = School::class;

  public function definition()
  {
    return [
      'msacco_number' => $this->faker->unique()->numerify('MSACCO###'),
      'name' => $this->faker->company,
      'email' => $this->faker->unique()->safeEmail,
      'address' => $this->faker->address,
      'type' => $this->faker->randomElement(['pre-primary', 'primary', 'secondary', 'tertiary']),
      'prefix' => $this->faker->unique()->regexify('[A-Z]{3}'),];
  }
}
