<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up()
  {
    if (!Schema::hasTable('departments')) {
      Schema::create('departments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->index();
        $table->string('name');
        $table->text('description')->nullable();
        $table->string('head_of_department')->nullable();
        $table->string('teacher_id')->nullable();
        $table->string('status')->default('active');
        $table->timestamps();
      });
    }
  }



  public function down()
  {
    Schema::dropIfExists('departments');
  }
};
