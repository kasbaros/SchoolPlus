<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {


  public function up(): void
  {
    if (!Schema::hasTable('payment_plan_installments')) {
      Schema::create('payment_plan_installments', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('payment_plan_id');
        $table->integer('installment_number');
        $table->decimal('amount', 10, 2);
        $table->date('due_date');
        $table->date('paid_date')->nullable();
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->enum('status', ['pending', 'paid', 'overdue', 'partial'])->default('pending');
        $table->string('reference')->nullable();
        $table->text('notes')->nullable();
        $table->timestamps();

        $table->foreign('payment_plan_id')->references('id')->on('payment_plans')->onDelete('cascade');

        $table->index(['payment_plan_id', 'installment_number'], 'ppi_plan_installment_idx');
        $table->index(['status', 'due_date'], 'ppi_status_due_date_idx');
      });
    }
  }


  public function down(): void
  {
    Schema::dropIfExists('payment_plan_installments');
  }
};
