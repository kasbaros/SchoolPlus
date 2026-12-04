<?php

namespace Database\Seeders;

use App\Models\FinancialAidProgram;
use App\Models\School;
use Illuminate\Database\Seeder;

class FinancialAidProgramSeeder extends Seeder
{
    /**
     * Default financial aid program templates that can be seeded for each school.
     */
    protected array $defaultPrograms = [
        [
            'name' => 'Staff Child Discount',
            'code' => 'STAFF-CHILD',
            'description' => 'Discount for children of school staff members',
            'type' => 'discount',
            'source_type' => 'school',
            'coverage_type' => 'percentage',
            'coverage_value' => 50.00,
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => true,
        ],
        [
            'name' => 'Sibling Discount',
            'code' => 'SIBLING',
            'description' => 'Discount for families with multiple children enrolled',
            'type' => 'discount',
            'source_type' => 'school',
            'coverage_type' => 'percentage',
            'coverage_value' => 10.00,
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => true,
        ],
        [
            'name' => 'Academic Excellence Scholarship',
            'code' => 'ACAD-EXCEL',
            'description' => 'Scholarship for top performing students',
            'type' => 'scholarship',
            'source_type' => 'school',
            'coverage_type' => 'percentage',
            'coverage_value' => 25.00,
            'eligibility_criteria' => [
                'min_average' => 80,
                'min_attendance' => 90,
            ],
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => false,
            'renewal_criteria' => [
                'min_average' => 75,
                'min_attendance' => 85,
            ],
        ],
        [
            'name' => 'Sports Scholarship',
            'code' => 'SPORTS',
            'description' => 'Scholarship for outstanding athletes',
            'type' => 'scholarship',
            'source_type' => 'school',
            'coverage_type' => 'percentage',
            'coverage_value' => 20.00,
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => false,
        ],
        [
            'name' => 'Need-Based Bursary',
            'code' => 'NEED-BURSARY',
            'description' => 'Financial assistance for students from low-income families',
            'type' => 'bursary',
            'source_type' => 'school',
            'coverage_type' => 'percentage',
            'coverage_value' => 50.00,
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => false,
        ],
        [
            'name' => 'Orphan Support Bursary',
            'code' => 'ORPHAN',
            'description' => 'Full bursary support for orphaned students',
            'type' => 'bursary',
            'source_type' => 'school',
            'coverage_type' => 'full',
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => true,
        ],
        [
            'name' => 'Early Payment Discount',
            'code' => 'EARLY-PAY',
            'description' => 'Discount for fees paid before term starts',
            'type' => 'discount',
            'source_type' => 'school',
            'coverage_type' => 'percentage',
            'coverage_value' => 5.00,
            'auto_apply' => false,
            'requires_approval' => false,
            'renewable' => false,
            'auto_renew' => false,
        ],
        [
            'name' => 'Development Levy Waiver',
            'code' => 'DEV-WAIVER',
            'description' => 'Waiver for development levy component',
            'type' => 'waiver',
            'source_type' => 'school',
            'coverage_type' => 'specific_components',
            'covered_components' => ['development'],
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => true,
        ],
        [
            'name' => 'Church/NGO Sponsorship',
            'code' => 'NGO-SPONSOR',
            'description' => 'Sponsorship from churches or non-governmental organizations',
            'type' => 'sponsorship',
            'source_type' => 'ngo',
            'coverage_type' => 'fixed_amount',
            'coverage_value' => 500000.00,
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => false,
        ],
        [
            'name' => 'Corporate Sponsorship',
            'code' => 'CORP-SPONSOR',
            'description' => 'Sponsorship from corporate partners',
            'type' => 'sponsorship',
            'source_type' => 'corporate',
            'coverage_type' => 'fixed_amount',
            'coverage_value' => 1000000.00,
            'auto_apply' => false,
            'requires_approval' => true,
            'renewable' => true,
            'auto_renew' => false,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding Financial Aid Programs...');

        // Get all schools
        $schools = School::all();

        if ($schools->isEmpty()) {
            $this->command->warn('No schools found. Skipping financial aid program seeding.');
            return;
        }

        foreach ($schools as $school) {
            $this->seedSchoolPrograms($school);
        }

        $this->command->info('Financial Aid Programs seeded successfully!');
    }

    /**
     * Seed default programs for a specific school
     */
    public function seedSchoolPrograms(School $school): void
    {
        foreach ($this->defaultPrograms as $programData) {
            // Check if program already exists for this school
            $exists = FinancialAidProgram::where('school_id', $school->id)
                ->where('code', $programData['code'])
                ->exists();

            if (!$exists) {
                FinancialAidProgram::create([
                    'school_id' => $school->id,
                    ...$programData,
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Seed programs for a single school (can be called from setup wizard)
     */
    public static function seedForSchool(School $school): void
    {
        $seeder = new self();
        $seeder->seedSchoolPrograms($school);
    }
}
