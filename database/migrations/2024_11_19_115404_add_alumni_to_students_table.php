<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAlumniToStudentsTable extends Migration
{


  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->boolean('alumni')->default(false)->after('deactivated');
    });
  }



  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropColumn('alumni');
    });
  }
}
