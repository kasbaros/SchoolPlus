<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('notifications')) {
      Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->unsignedBigInteger('school_id')->index();
        $table->string('type');
        $table->json('data');
        $table->timestamp('read_at')->nullable();
        $table->unsignedBigInteger('notifiable_id');
        $table->string('notifiable_type');
        $table->timestamps();

        $table->index(['notifiable_id', 'notifiable_type'], 'notifications_notifiable_id_notifiable_type_index');
      });
    }
  }



  public function down(): void
  {
    if (Schema::hasTable('notifications')) {
      Schema::dropIfExists('notifications');
    }
  }
};
