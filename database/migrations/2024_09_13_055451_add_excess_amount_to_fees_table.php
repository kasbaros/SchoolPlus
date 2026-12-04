<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExcessAmountToFeesTable extends Migration
{
  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('excess_amount', 15, 2)->default(0)->after('amount_due');
    });
  }

  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropColumn('excess_amount');
    });
  }
}
