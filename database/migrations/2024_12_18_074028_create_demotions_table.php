<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDemotionsTable extends Migration
{


  public function up()
  {
    Schema::create('demotions', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('from_class_id');
      $table->unsignedBigInteger('to_class_id')->nullable();
      $table->unsignedBigInteger('school_id');
      $table->string('reason');
      $table->string('status')->default('demoted');
      $table->dateTime('demoted_at')->nullable();
      $table->integer('academic_year')->nullable();
      $table->unsignedBigInteger('issued_by')->nullable();
      $table->text('notes')->nullable();
      $table->timestamps();

      $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
      $table->foreign('from_class_id')->references('id')->on('classes')->onDelete('cascade');
      $table->foreign('to_class_id')->references('id')->on('classes')->onDelete('cascade');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
      $table->foreign('issued_by')->references('id')->on('users')->onDelete('set null');
    });
  }



  public function down()
  {
    Schema::dropIfExists('demotions');
  }
}
