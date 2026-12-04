<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateFeesStructuresTable extends Migration
{


  public function up()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropForeign(['class_id']);
      $table->dropColumn('class_id');

      $table->integer('class_level');

    });
  }



  public function down()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropColumn('class_level');

      $table->bigInteger('class_id')->unsigned();

      $table->unique(['school_id', 'term_id', 'class_id', 'year'], 'fees_structure_school_term_class_year_unique');
      $table->unique(['school_id', 'term_id', 'class_id', 'year'], 'fees_structure_term_class_year_unique');

      $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
    });
  }
}
