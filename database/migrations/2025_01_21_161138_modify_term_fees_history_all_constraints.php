<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    Schema::table('term_fees_history', function (Blueprint $table) {
      $table->dropForeign(['term_id']);
      $table->dropForeign(['fees_structure_id']);

      $table->unsignedBigInteger('term_id')->nullable()->change();
      $table->unsignedBigInteger('fees_structure_id')->nullable()->change();

      $table->foreign('term_id')
        ->references('id')
        ->on('terms')
        ->nullOnDelete();

      $table->foreign('fees_structure_id')
        ->references('id')
        ->on('fees_structures')
        ->nullOnDelete();
    });
  }

  public function down()
  {
    Schema::table('term_fees_history', function (Blueprint $table) {
      $table->dropForeign(['term_id']);
      $table->dropForeign(['fees_structure_id']);

      $table->unsignedBigInteger('term_id')->nullable(false)->change();
      $table->unsignedBigInteger('fees_structure_id')->nullable(false)->change();

      $table->foreign('term_id')
        ->references('id')
        ->on('terms');

      $table->foreign('fees_structure_id')
        ->references('id')
        ->on('fees_structures');
    });
  }
};
