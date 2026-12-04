<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{


  public function run(): void
  {
    $schools = School::all();

    foreach ($schools as $index => $school) {
      $emails = ['bkasule@fltug.com', 'invinsiblebaros@yahoo.com'];

      User::create([
        'school_id' => $school->id,
        'name' => 'Admin of ' . $school->name,
        'email' => $emails[$index % count($emails)],
        'password' => Hash::make('2SucceeD@123'),
        'role' => 'admin',
      ]);
    }
  }
}
