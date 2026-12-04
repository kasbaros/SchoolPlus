<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddScholarSegmentToFeesStructuresTable extends Migration
{


  public function up()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->string('scholar_segment', 20)->after('scholar_type')->default('Default');
    });
  }



  public function down()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropColumn('scholar_segment');
    });
  }
}
