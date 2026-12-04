<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{




  public function up(): void
  {
    Schema::create('users', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id')->nullable();
      $table->string('name');
      $table->string('email')->unique();
      $table->string('password');
      $table->enum('role', ['admin', 'teacher', 'student'])->default('admin');
      $table->string('email_verification_token')->nullable();
      $table->timestamp('email_verified_at')->nullable();
      $table->string('two_factor_secret')->nullable();
      $table->json('two_factor_recovery_codes')->nullable();
      $table->boolean('two_factor_enabled')->default(false);
      $table->string('password_reset_token')->nullable();
      $table->rememberToken();
      $table->timestamps();

      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
    });
  }




    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};



