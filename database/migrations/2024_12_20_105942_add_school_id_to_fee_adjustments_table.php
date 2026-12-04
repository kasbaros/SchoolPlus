<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSchoolIdToFeeAdjustmentsTable extends Migration
{


  public function up()
  {
    Schema::table('fee_adjustments', function (Blueprint $table) {
      $table->unsignedBigInteger('school_id')->after('id');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
    });
  }



  public function down()
  {
    Schema::table('fee_adjustments', function (Blueprint $table) {
      $table->dropForeign(['school_id']);
      $table->dropColumn('school_id');
    });
  }
}
