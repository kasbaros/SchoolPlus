<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOrderColumnToClassesTable extends Migration
{


  public function up()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->integer('order')->after('name');
    });
  }



  public function down()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->dropColumn('order');
    });
  }
}
