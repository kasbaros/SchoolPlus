<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up()
  {
    Schema::create('students', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->onDelete('cascade');
      $table->foreignId('class_id')->constrained()->onDelete('cascade');
      $table->string('student_code')->unique();
      $table->string('first_name');
      $table->string('surname');
      $table->string('other_names')->nullable();
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('students');
  }
};
