<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTwoFactorTypeToUsersTable extends Migration
{


  public function up()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->string('two_factor_type')->nullable();
    });
  }



  public function down()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->dropColumn('two_factor_type');
    });
  }
}
