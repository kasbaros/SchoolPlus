<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('student_contacts')) {
      Schema::create('student_contacts', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('school_id');
        $table->unsignedBigInteger('student_id');
        $table->enum('contact_type', ['sms', 'email', 'call', 'meeting']);
        $table->string('recipient_phone')->nullable();
        $table->string('recipient_email')->nullable();
        $table->string('subject')->nullable();
        $table->text('message');
        $table->enum('status', ['pending', 'sent', 'delivered', 'failed', 'read'])->default('pending');
        $table->string('external_id')->nullable();
        $table->json('metadata')->nullable();
        $table->timestamp('sent_at')->nullable();
        $table->timestamp('delivered_at')->nullable();
        $table->timestamp('read_at')->nullable();
        $table->text('error_message')->nullable();
        $table->unsignedBigInteger('sent_by');
        $table->timestamps();

        $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        $table->foreign('sent_by')->references('id')->on('users')->onDelete('cascade');

        $table->index(['school_id', 'student_id']);
        $table->index(['contact_type', 'status']);
        $table->index('sent_at');
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('student_contacts');
  }
};
