<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    // Check if table exists
    if (Schema::hasTable('attendance')) {
      // First, update any NULL session values to 'full_day'
      DB::table('attendance')
        ->whereNull('session')
        ->orWhere('session', '')
        ->update(['session' => 'full_day']);

      // Alter the session column to be an enum with default
      DB::statement("ALTER TABLE attendance MODIFY COLUMN session ENUM('morning', 'afternoon', 'full_day') NOT NULL DEFAULT 'full_day'");

      // Add new index for school_id, date, session if it doesn't exist
      $indexes = DB::select("SHOW INDEXES FROM attendance WHERE Key_name = 'attendance_school_id_date_session_index'");
      if (empty($indexes)) {
        DB::statement('CREATE INDEX attendance_school_id_date_session_index ON attendance (school_id, date, session)');
      }

      // Add unique constraint for student_id, date, session if it doesn't exist
      $constraints = DB::select("SHOW INDEXES FROM attendance WHERE Key_name = 'attendance_student_date_session_unique'");
      if (empty($constraints)) {
        try {
          DB::statement('ALTER TABLE attendance ADD UNIQUE attendance_student_date_session_unique (student_id, date, session)');
        } catch (\Exception $e) {
          // If constraint already exists or fails, log and continue
          \Log::info('Unique constraint may already exist: ' . $e->getMessage());
        }
      }
    }
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    if (Schema::hasTable('attendance')) {
      // Drop the unique constraint
      try {
        DB::statement('ALTER TABLE attendance DROP INDEX attendance_student_date_session_unique');
      } catch (\Exception $e) {
        \Log::info('Error dropping unique constraint: ' . $e->getMessage());
      }

      // Drop the index
      try {
        DB::statement('DROP INDEX attendance_school_id_date_session_index ON attendance');
      } catch (\Exception $e) {
        \Log::info('Error dropping index: ' . $e->getMessage());
      }

      // Revert session to nullable string
      DB::statement('ALTER TABLE attendance MODIFY COLUMN session VARCHAR(255) NULL');
    }
  }
};
