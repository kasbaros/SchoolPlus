<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    Schema::table('notifications', function (Blueprint $table) {
      if (!Schema::hasColumn('notifications', 'school_id')) {
        $table->unsignedBigInteger('school_id')->nullable()->after('id');

      }

      $indexExists = collect(DB::select("SHOW INDEXES FROM notifications WHERE Key_name = 'notifications_notifiable_id_notifiable_type_index'"))->isNotEmpty();
      if (!$indexExists) {
        $table->index(['notifiable_id', 'notifiable_type']);
      }

      if (!Schema::hasColumn('notifications', 'is_read')) {
        $table->boolean('is_read')->default(false);
      }

      if (!Schema::hasColumn('notifications', 'read_at')) {
        $table->timestamp('read_at')->nullable();
      }
    });
  }



  public function down(): void
  {
    Schema::table('notifications', function (Blueprint $table) {
      $columns = [];

      if (Schema::hasColumn('notifications', 'is_read')) {
        $columns[] = 'is_read';
      }

      if (Schema::hasColumn('notifications', 'read_at')) {
        $columns[] = 'read_at';
      }

      if (Schema::hasColumn('notifications', 'school_id')) {
        $columns[] = 'school_id';
      }

      if (!empty($columns)) {
        $table->dropColumn($columns);
      }

    });
  }
};
