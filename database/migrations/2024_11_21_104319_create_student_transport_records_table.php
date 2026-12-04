<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudentTransportRecordsTable extends Migration
{


  public function up()
  {
    Schema::create('student_transport_records', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('school_id');
      $table->string('transport_mode');
      $table->string('route_number')->nullable();
      $table->timestamps();

      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
    });
  }



  public function down()
  {
    Schema::dropIfExists('student_transport_records');
  }
}
