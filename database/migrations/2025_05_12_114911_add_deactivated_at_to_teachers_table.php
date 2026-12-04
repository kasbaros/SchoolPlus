<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeactivatedAtToTeachersTable extends Migration
{
  public function up()
  {
    Schema::table('teachers', function (Blueprint $table) {
      $table->timestamp('deactivated_at')->nullable()->after('status');
    });
  }

  public function down()
  {
    Schema::table('teachers', function (Blueprint $table) {
      $table->dropColumn('deactivated_at');
    });
  }
}
