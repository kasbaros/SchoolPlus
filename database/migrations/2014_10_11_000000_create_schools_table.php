<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::create('schools', function (Blueprint $table) {
      $table->id();
      $table->string('msacco_number')->unique();
      $table->string('name');
      $table->string('email')->unique();
      $table->string('address');
      $table->enum('type', ['pre-primary', 'primary', 'secondary', 'tertiary']);
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('schools');
  }
};
