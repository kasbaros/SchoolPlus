<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSchoolIdToMultipleTables extends Migration
{
  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->unsignedBigInteger('school_id')->after('id');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
    });

    Schema::table('student_statements', function (Blueprint $table) {
      $table->unsignedBigInteger('school_id')->after('id');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
    });

    Schema::table('activity_log', function (Blueprint $table) {
      $table->unsignedBigInteger('school_id')->nullable()->after('id');
      $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
    });
  }

  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropForeign(['school_id']);
      $table->dropColumn('school_id');
    });

    Schema::table('student_statements', function (Blueprint $table) {
      $table->dropForeign(['school_id']);
      $table->dropColumn('school_id');
    });

    Schema::table('activity_log', function (Blueprint $table) {
      $table->dropForeign(['school_id']);
      $table->dropColumn('school_id');
    });
  }
}
