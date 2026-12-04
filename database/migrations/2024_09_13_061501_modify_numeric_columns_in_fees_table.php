<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyNumericColumnsInFeesTable extends Migration
{
  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('amount_paid', 15, 2)->change();
      $table->decimal('amount_due', 15, 2)->change();
      $table->decimal('excess_amount', 15, 2)->default(0)->change();
    });
  }

  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('amount_paid', 8, 2)->change();
      $table->decimal('amount_due', 8, 2)->change();
      $table->decimal('excess_amount', 8, 2)->default(null)->change();
    });

  }
}
