<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->unique(['school_id', 'academic_year', 'start_date', 'end_date'], 'terms_unique_constraint');
        });
    }

    public function down()
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->dropUnique('terms_unique_constraint');
        });
    }
};