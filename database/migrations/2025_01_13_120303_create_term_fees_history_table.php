<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTermFeesHistoryTable extends Migration
{
  public function up()
  {
    Schema::create('term_fees_history', function (Blueprint $table) {
      $table->id();
      $table->foreignId('student_id')->constrained();
      $table->foreignId('school_id')->constrained();
      $table->foreignId('term_id')->constrained();
      $table->foreignId('fees_structure_id')->constrained();
      $table->decimal('amount_paid', 10, 2)->default(0);
      $table->decimal('amount_due', 10, 2)->default(0);
      $table->decimal('expected_amount', 10, 2);
      $table->decimal('excess_amount', 10, 2)->default(0);
      $table->date('payment_date');
      $table->timestamps();

      $table->index(['student_id', 'term_id']);
    });
  }
}
