<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up()
  {
    Schema::create('fees_structures', function (Blueprint $table) {
      $table->id();
      $table->foreignId('term_id')->constrained()->onDelete('cascade');
      $table->foreignId('class_id')->constrained()->onDelete('cascade');
      $table->decimal('amount', 10, 2);
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('fees_structures');
  }
};
