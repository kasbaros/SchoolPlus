<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPhotoToTeachersTable extends Migration
{


  public function up()
  {
    Schema::table('teachers', function (Blueprint $table) {
      $table->string('photo')->nullable()->after('qualification');
    });
  }



  public function down()
  {
    Schema::table('teachers', function (Blueprint $table) {
      $table->dropColumn('photo');
    });
  }
}
