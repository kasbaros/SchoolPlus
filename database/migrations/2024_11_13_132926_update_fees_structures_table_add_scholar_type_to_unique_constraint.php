<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateFeesStructuresTableAddScholarTypeToUniqueConstraint extends Migration
{


  public function up()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->unique(['school_id', 'term_id', 'class_level', 'year', 'scholar_type'], 'fees_structure_school_term_class_level_year_scholar_unique');
    });
  }



  public function down()
  {
    Schema::table('fees_structures', function (Blueprint $table) {
      $table->dropUnique('fees_structure_school_term_class_level_year_scholar_unique');

      $table->unique(['school_id', 'term_id', 'class_level', 'year'], 'fees_structure_school_term_class_level_year_unique');
    });
  }
}
