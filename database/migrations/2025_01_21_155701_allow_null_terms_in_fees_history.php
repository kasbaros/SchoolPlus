<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::table('term_fees_history', function (Blueprint $table) {
      $table->foreignId('term_id')->nullable()->change();
    });
  }

  public function down()
  {
    Schema::table('term_fees_history', function (Blueprint $table) {
      $table->foreignId('term_id')->nullable(false)->change();
    });
  }
};
