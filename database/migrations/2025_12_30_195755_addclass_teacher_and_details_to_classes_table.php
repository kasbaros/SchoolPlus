<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    Schema::table('classes', function (Blueprint $table) {
      // Add class teacher relationship
      if (!Schema::hasColumn('classes', 'class_teacher_id')) {
        $table->foreignId('class_teacher_id')->nullable()->after('order')
          ->constrained('teachers')->nullOnDelete();
      }

      // Add location fields
      if (!Schema::hasColumn('classes', 'building')) {
        $table->string('building')->nullable()->after('class_teacher_id');
      }
      if (!Schema::hasColumn('classes', 'room')) {
        $table->string('room', 100)->nullable()->after('building');
      }

      // Add capacity
      if (!Schema::hasColumn('classes', 'capacity')) {
        $table->unsignedInteger('capacity')->nullable()->after('room');
      }

      // Add description
      if (!Schema::hasColumn('classes', 'description')) {
        $table->text('description')->nullable()->after('capacity');
      }
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::table('classes', function (Blueprint $table) {
      // Drop foreign key first
      if (Schema::hasColumn('classes', 'class_teacher_id')) {
        $table->dropForeign(['class_teacher_id']);
        $table->dropColumn('class_teacher_id');
      }

      $columns = ['building', 'room', 'capacity', 'description'];
      foreach ($columns as $column) {
        if (Schema::hasColumn('classes', $column)) {
          $table->dropColumn($column);
        }
      }
    });
  }
};
