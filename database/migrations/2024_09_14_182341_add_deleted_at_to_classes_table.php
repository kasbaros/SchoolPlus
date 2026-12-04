<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeletedAtToClassesTable extends Migration
{


  public function up()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->softDeletes();
    });
  }



  public function down()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->dropSoftDeletes();
    });
  }
}
