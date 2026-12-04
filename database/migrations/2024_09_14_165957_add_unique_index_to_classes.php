<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUniqueIndexToClasses extends Migration
{
  public function up()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->unique(['school_id', 'name', 'level'], 'unique_school_name_level');
    });
  }

  public function down()
  {
    Schema::table('classes', function (Blueprint $table) {
      $table->dropUnique('unique_school_name_level');
    });
  }
}
