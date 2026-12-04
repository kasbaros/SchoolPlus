<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyStudentsTableForTermTracking extends Migration
{
  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->unsignedBigInteger('current_term_id')->nullable()->after('current_study_term');

      $table->foreign('current_term_id')
        ->references('id')
        ->on('terms')
        ->onDelete('set null');

    });
  }

  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropForeign(['current_term_id']);
      $table->dropColumn('current_term_id');
    });
  }
}
