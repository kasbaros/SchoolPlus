<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    // Add school_id to roles table if not exists
    if (!Schema::hasColumn('roles', 'school_id')) {
      Schema::table('roles', function (Blueprint $table) {
        $table->unsignedBigInteger('school_id')->nullable()->after('guard_name');
        $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
      });
    }

    // Add school_id to model_has_roles table if not exists
    if (!Schema::hasColumn('model_has_roles', 'school_id')) {
      Schema::table('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('school_id')->nullable()->after('model_type');
      });
    }

    // Add school_id to model_has_permissions table if not exists
    if (!Schema::hasColumn('model_has_permissions', 'school_id')) {
      Schema::table('model_has_permissions', function (Blueprint $table) {
        $table->unsignedBigInteger('school_id')->nullable()->after('model_type');
      });
    }

    // Update the unique constraint on roles table
    Schema::table('roles', function (Blueprint $table) {
      // Drop old unique constraint
      $table->dropUnique(['name', 'guard_name']);
      // Add new unique constraint including school_id
      $table->unique(['name', 'guard_name', 'school_id']);
    });
  }

  public function down()
  {
    Schema::table('roles', function (Blueprint $table) {
      $table->dropUnique(['name', 'guard_name', 'school_id']);
      $table->unique(['name', 'guard_name']);
      $table->dropForeign(['school_id']);
      $table->dropColumn('school_id');
    });

    Schema::table('model_has_roles', function (Blueprint $table) {
      $table->dropColumn('school_id');
    });

    Schema::table('model_has_permissions', function (Blueprint $table) {
      $table->dropColumn('school_id');
    });
  }
};
