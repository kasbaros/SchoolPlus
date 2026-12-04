<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ImproveStudentStatementsTable extends Migration
{
  public function up()
  {
    Schema::table('student_statements', function (Blueprint $table) {
      $table->index('school_id');
      $table->index('student_id');
      $table->index('transaction_date');
    });
  }

  public function down()
  {
    Schema::table('student_statements', function (Blueprint $table) {
      $table->dropIndex(['school_id']);
      $table->dropIndex(['student_id']);
      $table->dropIndex(['transaction_date']);
    });
  }
}
