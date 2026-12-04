<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Subjects module, slice 1: A-level combinations, subsidiary rules,
   * elective rules, per-student enrolment and DOS change requests.
   */
  public function up(): void
  {
    // One row per school: optional behaviours, all off by default.
    Schema::create('school_subject_settings', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
      $table->boolean('subject_fees_enabled')->default(false);
      $table->boolean('per_stream_offerings')->default(false);
      $table->timestamps();
    });

    // Ordered rules that pick a combination's second subsidiary.
    Schema::create('subsidiary_rules', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->enum('condition', ['has_principal_math', 'is_science', 'has_economics', 'otherwise']);
      $table->enum('result', ['sub_ict', 'sub_math', 'choice']);
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->boolean('is_active')->default(true);
      $table->timestamps();

      $table->index(['school_id', 'sort_order']);
    });

    Schema::create('subject_combinations', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->string('code', 12);
      $table->string('name', 120)->nullable();
      $table->boolean('is_science')->default(false);
      $table->unsignedSmallInteger('capacity')->nullable();
      // What the second subsidiary resolved to, and how.
      $table->enum('subsidiary', ['sub_ict', 'sub_math', 'choice'])->default('choice');
      $table->foreignId('subsidiary_rule_id')->nullable()->constrained('subsidiary_rules')->nullOnDelete();
      $table->boolean('subsidiary_overridden')->default(false);
      $table->string('override_reason', 255)->nullable();
      $table->string('description', 255)->nullable();
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->boolean('is_active')->default(true);
      $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->softDeletes();

      $table->unique(['school_id', 'code']);
    });

    Schema::create('combination_subject', function (Blueprint $table) {
      $table->id();
      $table->foreignId('combination_id')->constrained('subject_combinations')->cascadeOnDelete();
      $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
      $table->enum('role', ['principal', 'subsidiary'])->default('principal');
      $table->unsignedTinyInteger('sort_order')->default(0);
      $table->timestamps();

      $table->unique(['combination_id', 'subject_id']);
    });

    // Which combinations a stream offers (only used when per-stream offerings are on).
    Schema::create('class_combination', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
      $table->foreignId('combination_id')->constrained('subject_combinations')->cascadeOnDelete();
      $table->unsignedSmallInteger('capacity')->nullable();
      $table->timestamps();

      $table->unique(['class_id', 'combination_id']);
    });

    // How many electives each class level takes.
    Schema::create('elective_rules', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->unsignedTinyInteger('level');
      $table->unsignedTinyInteger('min_electives')->default(0);
      $table->unsignedTinyInteger('max_electives')->default(0);
      $table->unsignedTinyInteger('max_with_exception')->nullable();
      $table->timestamps();

      $table->unique(['school_id', 'level']);
    });

    Schema::table('students', function (Blueprint $table) {
      $table->foreignId('combination_id')->nullable()->constrained('subject_combinations')->nullOnDelete();
      $table->boolean('extra_elective_allowed')->default(false);
    });

    Schema::create('subject_change_requests', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('student_id')->constrained()->cascadeOnDelete();
      $table->string('academic_year', 20);
      $table->enum('type', ['add', 'drop', 'swap', 'combination']);
      $table->foreignId('from_subject_id')->nullable()->constrained('subjects')->nullOnDelete();
      $table->foreignId('to_subject_id')->nullable()->constrained('subjects')->nullOnDelete();
      $table->foreignId('from_combination_id')->nullable()->constrained('subject_combinations')->nullOnDelete();
      $table->foreignId('to_combination_id')->nullable()->constrained('subject_combinations')->nullOnDelete();
      $table->text('reason')->nullable();
      $table->date('effective_date')->nullable();
      $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
      $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
      $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamp('reviewed_at')->nullable();
      $table->string('review_note', 500)->nullable();
      $table->timestamps();

      $table->index(['school_id', 'status']);
    });

    // A student's subjects for a year. History is kept: a drop ends the row.
    Schema::create('student_subjects', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained()->cascadeOnDelete();
      $table->foreignId('student_id')->constrained()->cascadeOnDelete();
      $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
      $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
      $table->foreignId('combination_id')->nullable()->constrained('subject_combinations')->nullOnDelete();
      $table->string('academic_year', 20);
      $table->enum('source', ['compulsory', 'elective', 'combination', 'manual'])->default('manual');
      $table->enum('status', ['active', 'dropped'])->default('active');
      $table->date('enrolled_at')->nullable();
      $table->date('dropped_at')->nullable();
      $table->foreignId('change_request_id')->nullable()->constrained('subject_change_requests')->nullOnDelete();
      $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();

      $table->index(['student_id', 'academic_year', 'status']);
      $table->index(['school_id', 'subject_id', 'academic_year']);
    });

    $this->seedPermissions();
  }

  protected function seedPermissions(): void
  {
    if (!Schema::hasTable('permissions')) {
      return;
    }
    $now = now();
    foreach (['manage subject combinations', 'approve subject changes'] as $name) {
      DB::table('permissions')->insertOrIgnore([
        'name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
      ]);
    }
    $permIds = DB::table('permissions')
      ->whereIn('name', ['manage subject combinations', 'approve subject changes'])
      ->where('guard_name', 'web')->pluck('id');
    $roleIds = DB::table('roles')
      ->whereIn('name', ['admin', 'Director of Studies', 'DOS', 'Head of Academics'])
      ->pluck('id');
    foreach ($roleIds as $roleId) {
      foreach ($permIds as $permId) {
        DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permId, 'role_id' => $roleId]);
      }
    }
    app()['cache']->forget(config('permission.cache.key', 'spatie.permission.cache'));
  }

  public function down(): void
  {
    Schema::dropIfExists('student_subjects');
    Schema::dropIfExists('subject_change_requests');
    Schema::table('students', function (Blueprint $table) {
      $table->dropConstrainedForeignId('combination_id');
      $table->dropColumn('extra_elective_allowed');
    });
    Schema::dropIfExists('elective_rules');
    Schema::dropIfExists('class_combination');
    Schema::dropIfExists('combination_subject');
    Schema::dropIfExists('subject_combinations');
    Schema::dropIfExists('subsidiary_rules');
    Schema::dropIfExists('school_subject_settings');

    $ids = DB::table('permissions')->whereIn('name', ['manage subject combinations', 'approve subject changes'])->pluck('id');
    DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
    DB::table('permissions')->whereIn('id', $ids)->delete();
  }
};
