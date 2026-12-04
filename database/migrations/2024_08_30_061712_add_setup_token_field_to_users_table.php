<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSetupTokenFieldToUsersTable extends Migration
{


  public function up()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->string('setup_token')->nullable()->after('remember_token');
    });
  }



  public function down()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->dropColumn('setup_token');
    });
  }
}
