<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExpectedAmountToFeesTable extends Migration
{
  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('expected_amount', 15, 2)->after('amount_due')->default(0.00);
    });
  }

  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropColumn('expected_amount');
    });
  }
}
