<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('reports')) {
      Schema::create('reports', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('school_id');
        $table->unsignedBigInteger('user_id');
        $table->string('type');
        $table->json('filters');
        $table->string('export_format')->nullable();
        $table->string('file_path')->nullable();
        $table->enum('status', ['pending', 'generated', 'failed'])->default('pending');
        $table->timestamp('generated_at')->nullable();
        $table->timestamps();

      });
    } else {
      Schema::table('reports', function (Blueprint $table) {
        if (!Schema::hasColumn('reports', 'school_id')) {
          $table->unsignedBigInteger('school_id')->after('id');
        }

        if (!Schema::hasColumn('reports', 'user_id')) {
          $table->unsignedBigInteger('user_id')->after('school_id');
        }

        if (!Schema::hasColumn('reports', 'type')) {
          $table->string('type')->after('user_id');
        }

        if (!Schema::hasColumn('reports', 'filters')) {
          $table->json('filters')->after('type');
        }

        if (!Schema::hasColumn('reports', 'export_format')) {
          $table->string('export_format')->nullable()->after('filters');
        }

        if (!Schema::hasColumn('reports', 'file_path')) {
          $table->string('file_path')->nullable()->after('export_format');
        }

        if (!Schema::hasColumn('reports', 'status')) {
          $table->enum('status', ['pending', 'generated', 'failed'])->default('pending')->after('file_path');
        }

        if (!Schema::hasColumn('reports', 'generated_at')) {
          $table->timestamp('generated_at')->nullable()->after('status');
        }
      });
    }
  }



  public function down(): void
  {
    if (Schema::hasTable('reports')) {
      $columnsAdded = false;
      $columnsToDrop = [];

      foreach (['school_id', 'user_id', 'type', 'filters', 'export_format', 'file_path', 'status', 'generated_at'] as $column) {
        if (Schema::hasColumn('reports', $column)) {
          $columnsAdded = true;
          $columnsToDrop[] = $column;
        }
      }

      if ($columnsAdded) {
        Schema::table('reports', function (Blueprint $table) use ($columnsToDrop) {

          $table->dropColumn($columnsToDrop);
        });
      } else {
        Schema::dropIfExists('reports');
      }
    }
  }
};
