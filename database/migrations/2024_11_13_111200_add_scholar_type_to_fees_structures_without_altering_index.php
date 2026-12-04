<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddScholarTypeToFeesStructuresWithoutAlteringIndex extends Migration
{
  public function up()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->string('scholar_type', 20)->after('class_level');
    });
  }

  public function down()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropColumn('scholar_type');
    });
  }
}
