<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTwoFactorAttemptsTable extends Migration
{
  public function up()
  {
    Schema::create('two_factor_attempts', function (Blueprint $table) {
      $table->id();
      $table->foreignId('two_factor_authentication_id')->constrained()->onDelete('cascade');
      $table->string('code');
      $table->boolean('used')->default(false);
      $table->timestamp('expires_at');
      $table->timestamps();
    });
  }

  public function down()
  {
    Schema::dropIfExists('two_factor_attempts');
  }
}
