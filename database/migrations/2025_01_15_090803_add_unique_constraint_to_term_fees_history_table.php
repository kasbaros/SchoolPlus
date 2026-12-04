<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUniqueConstraintToTermFeesHistoryTable extends Migration
{


  public function up()
  {
    Schema::table('term_fees_history', function (Blueprint $table) {
      $table->unique(['student_id', 'term_id', 'school_id'], 'unique_term_fees_history');
    });
  }



  public function down()
  {
    Schema::table('term_fees_history', function (Blueprint $table) {
      $table->dropUnique('unique_term_fees_history');
    });
  }
}
