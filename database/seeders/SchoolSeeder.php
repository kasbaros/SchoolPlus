<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SchoolSeeder extends Seeder
{
  public function run()
  {
    if (!Role::where('name', 'admin')->exists()) {
      $this->call(RolesAndPermissionsSeeder::class);
    }

    $schoolData = [
      [
        'msacco_number' => 'MS123456',
        'name' => 'Green Valley Primary School',
        'email' => 'bkasule@fltug.com',
        'address' => '123 Green Road, Cityville',
        'type' => 'primary',
        'levels' => json_encode(['min' => 'P1', 'max' => 'P7']),
        'user' => [
          'name' => 'Admin of Green Valley',
          'password' => '2SucceeD@123',
        ],
      ],
      [
        'msacco_number' => 'MS654321',
        'name' => 'Blue Ridge Secondary School',
        'email' => 'invinsiblebaros@yahoo.com',
        'address' => '456 Blue Street, Townsville',
        'type' => 'secondary',
        'levels' => json_encode(['min' => 'S1', 'max' => 'S6']),
        'user' => [
          'name' => 'Admin of Blue Ridge',
          'password' => 'LetMe!Pass123',
        ],
      ],
      [
        'msacco_number' => 'MS789012',
        'name' => 'Sunshine Primary School',
        'email' => 'admin@sunshineprimary.edu',
        'address' => '789 Sunny Lane, Brightonville',
        'type' => 'primary',
        'levels' => json_encode(['min' => 'P1', 'max' => 'P7']),
        'user' => [
          'name' => 'Admin of Sunshine Primary',
          'password' => 'Sun$hine2025',
        ],
      ],
      [
        'msacco_number' => 'MS345678',
        'name' => 'Oakwood Secondary School',
        'email' => 'principal@oakwoodsecondary.edu',
        'address' => '321 Oak Avenue, Forestville',
        'type' => 'secondary',
        'levels' => json_encode(['min' => 'S1', 'max' => 'S6']),
        'user' => [
          'name' => 'Admin of Oakwood Secondary',
          'password' => 'Oak@Wood2025',
        ],
      ],
    ];

    foreach ($schoolData as $data) {
      $prefix = $this->generateNextPrefix();

      $school = School::create([
        'msacco_number' => $data['msacco_number'],
        'name' => $data['name'],
        'email' => $data['email'],
        'address' => $data['address'],
        'prefix' => $prefix,
        'type' => $data['type'],
        'levels' => $data['levels'],
      ]);

      $user = new User([
        'school_id' => $school->id,
        'name' => $data['user']['name'],
        'email' => $school->email,
        'password' => Hash::make($data['user']['password']),
        'email_verified_at' => now(),
      ]);

      $user->saveQuietly();

      $user->assignRole('admin');
    }
  }

  private function generateNextPrefix(): string
  {
    $lastSchool = School::orderBy('id', 'desc')->first();

    if (!$lastSchool) {
      return 'SCH01';
    }

    $currentPrefix = $lastSchool->prefix;

    if (preg_match('/([A-Z]+)(\d+)/', $currentPrefix, $matches)) {
      $letters = $matches[1];
      $number = (int)$matches[2];
      $newNumber = $number + 1;
      return $letters . str_pad($newNumber, 2, '0', STR_PAD_LEFT);
    }

    return $currentPrefix . '01';
  }
}
