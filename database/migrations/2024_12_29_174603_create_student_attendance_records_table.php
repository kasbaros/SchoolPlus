<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudentAttendanceRecordsTable extends Migration
{


  public function up()
  {
    Schema::create('attendance', function (Blueprint $table) {
      $table->id();
      $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
      $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
      $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
      $table->date('date');
      $table->time('check_in_time')->nullable();
      $table->time('check_out_time')->nullable();
      $table->enum('status', ['present', 'absent', 'late', 'excused', 'half_day'])->default('present');
      $table->string('remarks')->nullable();
      $table->string('absence_reason')->nullable();
      $table->boolean('is_approved')->default(true);
      $table->string('supporting_document')->nullable();
      $table->enum('session', ['morning', 'afternoon', 'full_day'])->default('full_day');
      $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
      $table->foreignId('marked_by')->constrained('users')->onDelete('cascade');
      $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('cascade');
      $table->timestamps();
      $table->softDeletes();

      $table->index(['school_id', 'class_id', 'date']);
      $table->index(['student_id', 'date']);
      $table->index(['school_id', 'date', 'session']);
      $table->unique(['student_id', 'date', 'session']);
    });
  }



  public function down()
  {
    Schema::dropIfExists('student_attendance_records');
  }
}

