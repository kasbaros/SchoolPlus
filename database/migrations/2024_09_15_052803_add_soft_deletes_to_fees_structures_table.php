<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSoftDeletesToFeesStructuresTable extends Migration
{


  public function up()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->softDeletes();
    });
  }



  public function down()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropSoftDeletes();
    });
  }
}
