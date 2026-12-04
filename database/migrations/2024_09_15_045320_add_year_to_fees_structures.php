<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddYearToFeesStructures extends Migration
{
  public function up()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      if (!Schema::hasColumn('fees_structures', 'year')) {
        $table->integer('year')->after('amount');
      }
    });
  }

  public function down()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropColumn('year');
    });
  }
}
