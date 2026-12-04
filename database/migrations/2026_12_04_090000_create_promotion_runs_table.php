<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per year-end promotion run, so a run can be reviewed and undone
 * as a whole. Older promotions keep a null promotion_run_id.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('promotion_runs', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
      $table->string('from_year', 20);
      $table->string('to_year', 20);
      $table->json('plan')->nullable();          // from class id => to class id | "graduate"
      $table->unsignedInteger('promoted_count')->default(0);
      $table->unsignedInteger('retained_count')->default(0);
      $table->unsignedInteger('graduated_count')->default(0);
      $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('undone_at')->nullable();
      $table->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();

      $table->index(['school_id', 'to_year']);
    });

    Schema::table('promotions', function (Blueprint $table) {
      $table->foreignId('promotion_run_id')->nullable()->after('school_id')
        ->constrained('promotion_runs')->nullOnDelete();
      $table->index(['school_id', 'academic_year']);
    });
  }

  public function down(): void
  {
    Schema::table('promotions', function (Blueprint $table) {
      $table->dropConstrainedForeignId('promotion_run_id');
      $table->dropIndex(['school_id', 'academic_year']);
    });
    Schema::dropIfExists('promotion_runs');
  }
};
