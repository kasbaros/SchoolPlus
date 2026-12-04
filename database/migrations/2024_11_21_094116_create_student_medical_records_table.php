<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudentMedicalRecordsTable extends Migration
{


  public function up()
  {
    Schema::create('student_medical_records', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('student_id');
      $table->string('student_code');
      $table->text('medical_history')->nullable();
      $table->text('allergies')->nullable();
      $table->text('current_medication')->nullable();
      $table->timestamps();

      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');

      $table->foreign('student_code')->references('student_code')->on('students')->onDelete('cascade');
    });
  }



  public function down()
  {
    Schema::dropIfExists('student_medical_records');
  }
}
