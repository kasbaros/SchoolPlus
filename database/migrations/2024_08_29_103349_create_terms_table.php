<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up()
  {
    Schema::create('terms', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->onDelete('cascade');
      $table->date('start_date');
      $table->date('end_date');
      $table->enum('type', ['1st', '2nd', '3rd']);
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('terms');
  }
};
