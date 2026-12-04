<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('attendance_check_ins')) {
      Schema::create('attendance_check_ins', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('attendance_plan_id');
        $table->unsignedBigInteger('student_id');
        $table->date('check_in_date');
        $table->time('check_in_time')->nullable();
        $table->enum('status', ['present', 'absent', 'late', 'excused']);
        $table->text('reason_for_absence')->nullable();
        $table->enum('follow_up_action', ['none', 'parent_call', 'home_visit', 'counseling', 'meeting', 'support_services'])->default('none');
        $table->text('notes')->nullable();
        $table->unsignedBigInteger('checked_by');
        $table->boolean('parent_notified')->default(false);
        $table->enum('notification_method', ['phone', 'email', 'sms', 'app'])->nullable();
        $table->timestamp('notification_time')->nullable();
        $table->timestamps();

        $table->foreign('attendance_plan_id')->references('id')->on('attendance_plans')->onDelete('cascade');
        $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        $table->foreign('checked_by')->references('id')->on('users')->onDelete('cascade');

        $table->index(['student_id', 'check_in_date']);
        $table->index(['attendance_plan_id', 'check_in_date']);
        $table->index('status');
        $table->unique(['student_id', 'check_in_date']);
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('attendance_check_ins');
  }
};
