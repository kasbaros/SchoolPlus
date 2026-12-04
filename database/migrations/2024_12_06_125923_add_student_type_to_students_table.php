<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStudentTypeToStudentsTable extends Migration
{


  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->string('student_type')->nullable()->after('date_of_birth');
    });
  }



  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropColumn('student_type');
    });
  }
}
