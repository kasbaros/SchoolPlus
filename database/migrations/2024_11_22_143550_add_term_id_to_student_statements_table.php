<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTermIdToStudentStatementsTable extends Migration
{
  public function up()
  {
    Schema::table('student_statements', function (Blueprint $table) {
      $table->unsignedBigInteger('term_id')->nullable();
      $table->foreign('term_id')->references('id')->on('terms')->onDelete('cascade');
    });
  }

  public function down()
  {
    Schema::table('student_statements', function (Blueprint $table) {
      $table->dropForeign(['term_id']);
      $table->dropColumn('term_id');
    });
  }
}
