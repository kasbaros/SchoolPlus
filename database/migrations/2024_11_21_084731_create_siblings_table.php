<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSiblingsTable extends Migration
{


  public function up()
  {
    Schema::create('siblings', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('student_id');
      $table->string('sibling_id');
      $table->unsignedBigInteger('class_id');
      $table->string('first_name');
      $table->unsignedBigInteger('school_id');
      $table->timestamps();

      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
      $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');

      $table->index(['student_id', 'school_id']);
    });
  }



  public function down()
  {
    Schema::dropIfExists('siblings');
  }
}
