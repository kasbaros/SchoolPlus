<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('department_teacher')) {
      Schema::create('department_teacher', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('department_id');
        $table->unsignedBigInteger('teacher_id');
        $table->date('joined_at')->nullable();
        $table->string('position')->nullable()->comment('Position within the department');
        $table->boolean('is_active')->default(true);
        $table->timestamps();

      });
    } else {
      Schema::table('department_teacher', function (Blueprint $table) {
        if (!Schema::hasColumn('department_teacher', 'joined_at')) {
          $table->date('joined_at')->nullable();
        }

        if (!Schema::hasColumn('department_teacher', 'position')) {
          $table->string('position')->nullable()->comment('Position within the department');
        }

        if (!Schema::hasColumn('department_teacher', 'is_active')) {
          $table->boolean('is_active')->default(true);
        }
      });
    }
  }



  public function down(): void
  {
    if (Schema::hasTable('department_teacher')) {
      if (Schema::hasColumn('department_teacher', 'joined_at') &&
        Schema::hasColumn('department_teacher', 'position') &&
        Schema::hasColumn('department_teacher', 'is_active')) {

        Schema::table('department_teacher', function (Blueprint $table) {
          $table->dropColumn(['joined_at', 'position', 'is_active']);
        });
      } else {
        Schema::dropIfExists('department_teacher');
      }
    }
  }
};
