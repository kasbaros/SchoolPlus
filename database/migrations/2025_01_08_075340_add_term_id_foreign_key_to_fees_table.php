<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTermIdForeignKeyToFeesTable extends Migration
{


  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->unsignedBigInteger('term_id')->nullable()->after('payment_date');

      $table->foreign('term_id')->references('id')->on('terms')->onDelete('set null');
    });
  }



  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropForeign(['term_id']);
      $table->dropColumn('term_id');
    });
  }
}
