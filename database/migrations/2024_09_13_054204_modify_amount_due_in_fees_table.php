<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyAmountDueInFeesTable extends Migration
{
  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('amount_due', 15, 2)->change();
    });
  }

  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('amount_due', 8, 2)->change();
    });
  }
}
