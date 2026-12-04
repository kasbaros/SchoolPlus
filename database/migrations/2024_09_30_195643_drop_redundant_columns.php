<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::table('users', function (Blueprint $table) {
      $columns = Schema::getColumnListing('users');

      if (in_array('two_factor_method', $columns)) {
        $table->dropColumn('two_factor_method');
      }
      if (in_array('two_factor_confirmed_at', $columns)) {
        $table->dropColumn('two_factor_confirmed_at');
      }
      if (in_array('two_factor_enabled', $columns)) {
        $table->dropColumn('two_factor_enabled');
      }
      if (in_array('password_reset_token', $columns)) {
        $table->dropColumn('password_reset_token');
      }
      if (in_array('verify_token', $columns)) {
        $table->dropColumn('verify_token');
      }
      if (in_array('verify_token_expires_at', $columns)) {
        $table->dropColumn('verify_token_expires_at');
      }
      if (in_array('isTwoFactorEnabled', $columns)) {
        $table->dropColumn('isTwoFactorEnabled');
      }

      if (!in_array('two_factor_type', $columns)) {
        $table->string('two_factor_type')->nullable()->after('email_verified_at');
      }
      if (!in_array('is_two_factor_enabled', $columns)) {
        $table->boolean('is_two_factor_enabled')->default(false)->after('two_factor_type');
      }
    });
  }

  public function down()
  {
    Schema::table('users', function (Blueprint $table) {
      $columns = Schema::getColumnListing('users');

      if (in_array('two_factor_type', $columns)) {
        $table->dropColumn('two_factor_type');
      }
      if (in_array('is_two_factor_enabled', $columns)) {
        $table->dropColumn('is_two_factor_enabled');
      }

      if (!in_array('two_factor_method', $columns)) {
        $table->string('two_factor_method')->nullable();
      }
      if (!in_array('two_factor_confirmed_at', $columns)) {
        $table->timestamp('two_factor_confirmed_at')->nullable();
      }
      if (!in_array('two_factor_enabled', $columns)) {
        $table->boolean('two_factor_enabled')->default(false);
      }
      if (!in_array('password_reset_token', $columns)) {
        $table->string('password_reset_token')->nullable();
      }
      if (!in_array('verify_token', $columns)) {
        $table->string('verify_token')->nullable();
      }
      if (!in_array('verify_token_expires_at', $columns)) {
        $table->timestamp('verify_token_expires_at')->nullable();
      }
      if (!in_array('isTwoFactorEnabled', $columns)) {
        $table->boolean('isTwoFactorEnabled')->default(false);
      }
    });
  }
};
