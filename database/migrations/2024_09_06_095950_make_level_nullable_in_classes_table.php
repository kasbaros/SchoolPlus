<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeLevelNullableInClassesTable extends Migration
{


  public function up()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->integer('level')->nullable()->change();
    });
  }



  public function down()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->integer('level')->nullable(false)->change();
    });
  }
}
