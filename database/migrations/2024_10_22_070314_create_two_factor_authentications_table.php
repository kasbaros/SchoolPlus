<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTwoFactorAuthenticationsTable extends Migration
{
  public function up()
  {
    Schema::create('two_factor_authentications', function (Blueprint $table) {
      $table->id();
      $table->foreignId('user_id')->constrained()->onDelete('cascade');
      $table->string('method');
      $table->boolean('is_enabled')->default(false);
      $table->json('settings')->nullable();
      $table->json('backup_codes')->nullable();
      $table->string('recovery_email')->nullable();
      $table->boolean('trusted_devices_enabled')->default(false);
      $table->timestamp('enabled_at')->nullable();
      $table->timestamps();

      $table->unique(['user_id', 'method']);
    });
  }

  public function down()
  {
    Schema::dropIfExists('two_factor_authentications');
  }
}
