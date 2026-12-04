<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up()
  {
    // ✅ ONLY CREATE student_identifiers if it doesn't exist
    if (!Schema::hasTable('student_identifiers')) {
      Schema::create('student_identifiers', function (Blueprint $table) {
        $table->id();
        $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
        $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
        $table->enum('type', ['legacy', 'external', 'alt']);
        $table->string('code', 191);
        $table->string('source', 100)->nullable();
        $table->boolean('active')->default(true);
        $table->timestamp('created_at')->useCurrent();
        $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        $table->json('metadata')->nullable();
        $table->boolean('preferred_display')->default(false);

        $table->unique(['school_id', 'code'], 'unique_school_code');
        $table->unique(['student_id', 'type', 'code'], 'unique_student_type_code');
        $table->index('student_id');
        $table->index(['school_id', 'type']);
        $table->index('code');
      });
    }
  }

  public function down()
  {
    Schema::dropIfExists('student_identifiers');
  }
};
