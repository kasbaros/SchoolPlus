<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->string('role', 100)->default('teacher')->change();
    });
  }

  public function down()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->enum('role', ['admin', 'teacher', 'student'])->default('admin')->change();
    });
  }
};
