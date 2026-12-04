<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCurrentTermOfStudyInStudentsTable extends Migration
{



    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedTinyInteger('current_study_term')
                  ->default(1)
                  ->comment('Values: 1-3 representing terms in academic year')
                  ->after('class_id');
        });
    }



    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('current_study_term');
        });
    }
}