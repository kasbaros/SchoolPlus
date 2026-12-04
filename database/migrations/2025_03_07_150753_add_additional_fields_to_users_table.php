<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::table('users', function (Blueprint $table) {
      if (!Schema::hasColumn('users', 'gender')) {
        $table->string('gender')->nullable()->after('name');
      }

      if (!Schema::hasColumn('users', 'phone_number')) {
        $table->string('phone_number')->nullable()->after('gender');
      }

      if (!Schema::hasColumn('users', 'date_of_birth')) {
        $table->date('date_of_birth')->nullable()->after('phone_number');
      }

      if (!Schema::hasColumn('users', 'address')) {
        $table->text('address')->nullable()->after('date_of_birth');
      }

      if (!Schema::hasColumn('users', 'is_teacher')) {
        $table->boolean('is_teacher')->default(false)->after('address');
      }

      if (!Schema::hasColumn('users', 'teacher_id')) {
        $table->foreignId('teacher_id')->nullable()->after('is_teacher')
          ->constrained('teachers')
          ->nullOnDelete();
      }
    });
  }

  public function down(): void
  {
    Schema::table('users', function (Blueprint $table) {
      $foreignKeys = Schema::getConnection()
        ->getDoctrineSchemaManager()
        ->listTableForeignKeys('users');

      $hasForeignKey = collect($foreignKeys)
        ->map(fn($key) => $key->getName())
        ->contains(fn($name) => str_contains($name, 'teacher_id'));

      if ($hasForeignKey) {
        $table->dropForeign(['teacher_id']);
      }

      $columns = [
        'gender',
        'phone_number',
        'date_of_birth',
        'address',
        'is_teacher',
        'teacher_id'
      ];

      $existingColumns = [];
      foreach ($columns as $column) {
        if (Schema::hasColumn('users', $column)) {
          $existingColumns[] = $column;
        }
      }

      if (!empty($existingColumns)) {
        $table->dropColumn($existingColumns);
      }
    });
  }
};
