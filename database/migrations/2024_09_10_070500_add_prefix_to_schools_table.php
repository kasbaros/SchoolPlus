<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPrefixToSchoolsTable extends Migration
{


  public function up()
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->string('prefix')->unique()->after('address');
    });
  }



  public function down()
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->dropColumn('prefix');
    });
  }
}
