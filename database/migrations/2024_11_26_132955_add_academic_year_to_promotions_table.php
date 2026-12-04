<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAcademicYearToPromotionsTable extends Migration
{


  public function up()
  {
    Schema::table('promotions', function (Blueprint $table) {
      $table->string('academic_year', 9)->after('promoted_at')->notNull();
    });
  }



  public function down()
  {
    Schema::table('promotions', function (Blueprint $table) {
      $table->dropColumn('academic_year');
    });
  }
}
