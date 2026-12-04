<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCurrentAmountDueToStudentsTable extends Migration
{


  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->decimal('current_amount_due', 10, 2)->default(0)->after('class_id');
    });
  }



  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropColumn('current_amount_due');
    });
  }
}
