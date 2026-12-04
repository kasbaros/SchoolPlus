<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsCurrentToTermsTable extends Migration
{


  public function up()
  {
    Schema::table('terms', function (Blueprint $table) {
      $table->boolean('is_current')->default(false)->after('end_date');
    });
  }



  public function down()
  {
    Schema::table('terms', function (Blueprint $table) {
      $table->dropColumn('is_current');
    });
  }
}
