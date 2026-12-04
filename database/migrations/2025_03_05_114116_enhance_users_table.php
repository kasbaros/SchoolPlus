<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnhanceUsersTable extends Migration
{
  public function up(): void
  {
    Schema::table('users', function (Blueprint $table) {
      if (!Schema::hasColumn('users', 'username')) {
        $table->string('username')->unique()->nullable()->after('name');
      }

      if (!Schema::hasColumn('users', 'last_login_ip')) {
        $table->ipAddress('last_login_ip')->nullable()->after('email_verified_at');
      }

      if (!Schema::hasColumn('users', 'last_active_at')) {
        $table->timestamp('last_active_at')->nullable()->after('last_login_ip');
      }

      if (!Schema::hasColumn('users', 'locked_at')) {
        $table->timestamp('locked_at')->nullable()->after('last_active_at');
      }

      if (!Schema::hasColumn('users', 'lock_reason')) {
        $table->string('lock_reason')->nullable()->after('locked_at');
      }

      if (!Schema::hasColumn('users', 'deleted_at')) {
        $table->softDeletes()->after('updated_at');
      }
    });
  }

  public function down(): void
  {
    Schema::table('users', function (Blueprint $table) {
      $columns = ['username', 'last_login_ip', 'last_active_at', 'locked_at', 'lock_reason', 'deleted_at'];

      foreach ($columns as $column) {
        if (Schema::hasColumn('users', $column)) {
          $table->dropColumn($column);
        }
      }
    });
  }
}
