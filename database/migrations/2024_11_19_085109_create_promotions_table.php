<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePromotionsTable extends Migration
{


  public function up()
  {
    Schema::create('promotions', function (Blueprint $table) {
      $table->id();
      $table->foreignId('student_id')->constrained()->onDelete('cascade');
      $table->foreignId('school_id')->constrained()->onDelete('cascade');
      $table->foreignId('from_class_id')->constrained('classes')->onDelete('cascade');
      $table->foreignId('to_class_id')->nullable()->constrained('classes')->onDelete('cascade');
      $table->string('status');
      $table->timestamp('promoted_at');
      $table->timestamps();
    });
  }



  public function down()
  {
    Schema::dropIfExists('promotions');
  }
}
