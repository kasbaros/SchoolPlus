<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFeesTable extends Migration
{


  public function up()
  {
    Schema::create('fees', function (Blueprint $table) {
      $table->id();
      $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
      $table->decimal('amount_paid', 8, 2);
      $table->decimal('amount_due', 8, 2);
      $table->date('payment_date');
      $table->timestamps();
    });
  }



  public function down()
  {
    Schema::dropIfExists('fees');
  }
}
