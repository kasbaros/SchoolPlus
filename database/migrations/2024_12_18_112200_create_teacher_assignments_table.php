<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTeacherAssignmentsTable extends Migration
{
  public function up()
  {
    Schema::create('teacher_assignments', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('teacher_id');
      $table->unsignedBigInteger('class_id');
      $table->unsignedBigInteger('subject_id');
      $table->string('academic_year');
      $table->timestamps();

      $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('cascade');
      $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
      $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
    });
  }

  public function down()
  {
    Schema::dropIfExists('teacher_assignments');
  }
}
