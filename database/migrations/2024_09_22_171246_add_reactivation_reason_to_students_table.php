<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReactivationReasonToStudentsTable extends Migration
{


  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->text('reactivation_reason')->nullable()->after('deactivation_reason');
    });
  }



  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropColumn('reactivation_reason');
    });
  }
}
