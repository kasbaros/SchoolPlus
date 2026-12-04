<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeveloperSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $developerEmail = config('monitoring.developer_email');

    // Check if developer already exists
    $developer = User::where('email', $developerEmail)->first();

    if (!$developer) {
      User::create([
        'name' => 'System Developer',
        'email' => $developerEmail,
        'username' => 'developer',
        'password' => Hash::make('Developer@2025!'), // Strong default password
        'email_verified_at' => now(),
        'is_developer' => true,
        'school_id' => null, // Developer doesn't belong to any school
      ]);

      $this->command->info('Developer user created successfully!');
      $this->command->info('Email: ' . $developerEmail);
      $this->command->info('Password: Developer@2025!');
      $this->command->warn('Please change the password after first login!');
    } else {
      // Update existing user to be a developer
      $developer->update([
        'is_developer' => true,
        'school_id' => null,
      ]);

      $this->command->info('Existing user updated to developer status.');
      $this->command->info('Email: ' . $developerEmail);
    }
  }
}
