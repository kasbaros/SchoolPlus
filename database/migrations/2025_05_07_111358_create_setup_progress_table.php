<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSetupProgressTable extends Migration
{


  public function up()
  {
    if (!Schema::hasTable('setup_progress')) {
      Schema::create('setup_progress', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
        $table->foreignId('setup_assistant_id')->constrained('users')->onDelete('cascade');
        $table->boolean('students_uploaded')->default(false);
        $table->boolean('classes_created')->default(false);
        $table->boolean('terms_setup')->default(false);
        $table->boolean('fees_structure_setup')->default(false);
        $table->timestamp('last_activity')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamp('completed_at')->nullable();
        $table->string('completion_method')->nullable();
        $table->timestamps();
      });
    }

    if (!Schema::hasColumn('users', 'expires_at')) {
      Schema::table('users', function (Blueprint $table) {
        $table->timestamp('expires_at')->nullable();
      });
    }

    if (!Schema::hasColumn('users', 'status')) {
      Schema::table('users', function (Blueprint $table) {
        $table->string('status')->default('active');
      });
    }

    if (!Schema::hasColumn('users', 'deactivated_at')) {
      Schema::table('users', function (Blueprint $table) {
        $table->timestamp('deactivated_at')->nullable();
      });
    }

    if (!Schema::hasColumn('users', 'username')) {
      Schema::table('users', function (Blueprint $table) {
        $table->string('username')->nullable()->unique();
      });
    }
  }



  public function down()
  {
    Schema::dropIfExists('setup_progress');

  }
}
