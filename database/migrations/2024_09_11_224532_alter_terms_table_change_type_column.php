<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterTermsTableChangeTypeColumn extends Migration
{
  public function up()
  {
    Schema::table('terms', function (Blueprint $table) {
      $table->string('type', 50)->change();
    });
  }

  public function down()
  {
    Schema::table('terms', function (Blueprint $table) {
      $table->enum('type', ['1st', '2nd', '3rd'])->change();
    });
  }
}
