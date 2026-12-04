<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTwoFactorResetsTable extends Migration
{
  public function up()
  {
    Schema::create('two_factor_resets', function (Blueprint $table) {
      $table->id();
      $table->string('email')->index();
      $table->string('token');
      $table->timestamp('created_at')->nullable();
    });
  }

  public function down()
  {
    Schema::dropIfExists('two_factor_resets');
  }
}
