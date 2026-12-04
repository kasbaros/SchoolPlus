<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateUsersTableForVerificationTokens extends Migration
{


  public function up()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->dropColumn('setup_token');
      $table->dropColumn('setup_token_expires_at');

      $table->string('verify_token')->nullable()->after('remember_token');
      $table->timestamp('verify_token_expires_at')->nullable()->after('verify_token');
    });
  }



  public function down()
  {
    Schema::table('users', function (Blueprint $table) {
      $table->string('setup_token')->nullable()->after('remember_token');
      $table->timestamp('setup_token_expires_at')->nullable()->after('setup_token');

      $table->dropColumn('verify_token');
      $table->dropColumn('verify_token_expires_at');
    });
  }
}
