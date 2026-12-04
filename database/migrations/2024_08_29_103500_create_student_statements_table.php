<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up()
  {
    Schema::create('student_statements', function (Blueprint $table) {
      $table->id();
      $table->foreignId('student_id')->constrained()->onDelete('cascade');
      $table->date('transaction_date');
      $table->enum('transaction_type', ['credit', 'debit']);
      $table->decimal('amount', 10, 2);
      $table->decimal('balance', 10, 2);
      $table->string('narration')->nullable();
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('student_statements');
  }
};
