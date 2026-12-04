<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFeesStructureIdToFeesTable extends Migration
{


  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->unsignedBigInteger('fees_structure_id')->nullable()->after('student_id');

      $table->foreign('fees_structure_id')->references('id')->on('fees_structures')->onDelete('cascade');
    });
  }



  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropForeign(['fees_structure_id']);
      $table->dropColumn('fees_structure_id');
    });
  }
}
