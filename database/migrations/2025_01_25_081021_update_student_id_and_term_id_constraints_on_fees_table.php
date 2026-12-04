<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateStudentIdAndTermIdConstraintsOnFeesTable extends Migration
{


  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropForeign(['student_id']);
      $table->dropForeign(['term_id']);

      $table->foreign('student_id')
        ->references('id')
        ->on('students')
        ->onDelete('cascade');

      $table->foreign('term_id')
        ->references('id')
        ->on('terms')
        ->onDelete('set null');

      $table->unique(['student_id', 'term_id'], 'unique_student_term');
    });
  }



  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropUnique('unique_student_term');

      $table->dropForeign(['student_id']);
      $table->dropForeign(['term_id']);

      $table->foreign('student_id')
        ->references('id')
        ->on('students')
        ->onDelete('cascade');

      $table->foreign('term_id')
        ->references('id')
        ->on('terms')
        ->onDelete('set null');
    });
  }
}
