<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyCurrentStudyTermInStudentsTable extends Migration
{
  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->integer('current_study_term')->default(1)->change();
    });
  }

  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->tinyInteger('current_study_term')->default(1)->change();
    });
  }
}
