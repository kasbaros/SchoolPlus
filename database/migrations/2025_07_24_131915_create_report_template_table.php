<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    if (!Schema::hasTable('report_templates')) {
      Schema::create('report_templates', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('name');
        $table->string('type');
        $table->string('group_by');
        $table->json('metrics');
        $table->json('filters')->nullable();
        $table->timestamps();
        $table->index(['school_id', 'user_id']);
      });
    }
  }

  public function down()
  {
    Schema::dropIfExists('report_templates');
  }
};
