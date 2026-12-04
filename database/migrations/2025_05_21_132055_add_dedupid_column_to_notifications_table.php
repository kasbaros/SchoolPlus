<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::table('notifications', function (Blueprint $table) {
      $table->string('dedupe_id', 32)->nullable()->index();
    });
  }

  public function down()
  {
    Schema::table('notifications', function (Blueprint $table) {
      $table->dropColumn('dedupe_id');
    });
  }
};
