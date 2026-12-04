<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTeachersTable extends Migration
{
  public function up()
  {
    Schema::create('teachers', function (Blueprint $table) {
      $table->id();
      $table->string('first_name');
      $table->string('last_name');
      $table->string('email')->unique();
      $table->string('phone_number')->nullable();
      $table->text('address')->nullable();
      $table->date('dob')->nullable();
      $table->string('gender')->nullable();
      $table->date('hire_date')->nullable();
      $table->unsignedBigInteger('department_id')->nullable();
      $table->string('subject_specialization')->nullable();
      $table->string('qualification')->nullable();
      $table->enum('status', ['active', 'inactive'])->default('active');
      $table->string('profile_photo')->nullable();
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('teachers');
  }
}
