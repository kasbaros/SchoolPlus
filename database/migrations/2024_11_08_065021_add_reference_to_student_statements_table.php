<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReferenceToStudentStatementsTable extends Migration
{


  public function up()
  {
    Schema::table('student_statements', function (Blueprint $table) {
      $table->string('reference')->after('transaction_type')->nullable();
    });
  }



  public function down()
  {
    Schema::table('student_statements', function (Blueprint $table) {
      $table->dropColumn('reference');
    });
  }
}
