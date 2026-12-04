<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->string('legacy_code', 191)->nullable()->after('student_code');
    });
  }

  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropColumn('legacy_code');
    });
  }
};
