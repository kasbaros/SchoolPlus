<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('payment_plans')) {
      Schema::create('payment_plans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('school_id');
        $table->unsignedBigInteger('student_id');
        $table->decimal('total_amount', 10, 2);
        $table->decimal('installment_amount', 10, 2);
        $table->enum('installment_frequency', ['weekly', 'monthly', 'quarterly']);
        $table->date('start_date');
        $table->date('end_date')->nullable();
        $table->text('notes')->nullable();
        $table->enum('status', ['active', 'completed', 'cancelled', 'paused'])->default('active');
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->integer('payments_made')->default(0);
        $table->date('last_payment_date')->nullable();
        $table->date('next_payment_due')->nullable();
        $table->unsignedBigInteger('created_by');
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->timestamps();

        $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

        $table->index(['school_id', 'student_id']);
        $table->index(['status', 'next_payment_due']);
        $table->index('start_date');
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('payment_plans');
  }
};
