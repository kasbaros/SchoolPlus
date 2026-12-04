<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Remove2faColumnsFromUsersTable extends Migration
{


  public function up()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->dropColumn([
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_type',
        'is_two_factor_enabled'
      ]);
    });
  }



  public function down()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->string('two_factor_secret')->nullable();
      $table->json('two_factor_recovery_codes')->nullable();
      $table->string('two_factor_type')->nullable();
      $table->boolean('is_two_factor_enabled')->default(0);
    });
  }
}
