<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::table('invitations', function (Blueprint $table) {
      $table->foreignId('teacher_id')->nullable()->after('school_id')
        ->constrained()->nullOnDelete();
      $table->string('email')->after('teacher_id');
      $table->timestamp('accepted_at')->nullable()->after('expires_at');
    });
  }

  public function down(): void
  {
    Schema::table('invitations', function (Blueprint $table) {
      $table->dropForeign(['teacher_id']);
      $table->dropColumn(['teacher_id', 'email', 'accepted_at']);
    });
  }
};
