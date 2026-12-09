<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Receipts: one per payment, numbered per school without gaps.
 *
 * receipt_sequences holds each school's next number. It is read with a row lock
 * inside the payment's transaction, so two cashiers never get the same number and
 * a failed payment never uses one up.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::create('receipt_sequences', function (Blueprint $table) {
      $table->unsignedBigInteger('school_id')->primary();
      $table->unsignedBigInteger('next_number')->default(1);
      $table->timestamps();
    });

    Schema::create('receipts', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('school_id');
      $table->unsignedBigInteger('sequence');           // 123
      $table->string('number', 40);                      // AZ-R000123
      $table->unsignedBigInteger('student_id');
      $table->unsignedBigInteger('term_id')->nullable();
      $table->unsignedBigInteger('statement_id');        // the payment line
      $table->unsignedBigInteger('excess_statement_id')->nullable(); // its _EXCESS line, if overpaid

      $table->decimal('amount', 15, 2);                  // everything received, excess included
      $table->decimal('excess_amount', 15, 2)->default(0);
      $table->decimal('balance_after', 15, 2)->nullable();
      $table->date('paid_on');

      $table->string('method', 20);                      // cash | bank | sacco | msacco | bulk | other
      $table->string('method_label', 60)->nullable();    // the wording the ledger used
      $table->string('external_ref', 100)->nullable();   // bank slip / SACCO or MSACCO transaction no.
      $table->string('payer_name', 120)->nullable();
      $table->string('payer_phone', 30)->nullable();
      $table->string('channel', 10);                     // desk | api | bulk | backfill
      $table->unsignedBigInteger('received_by')->nullable(); // user; null for API payments
      $table->string('received_by_label', 120)->nullable();  // "MSACCO" or the user's name at the time
      $table->text('note')->nullable();

      $table->timestamp('issued_at');
      $table->boolean('issued_late')->default(false);    // numbered when first printed, after the payment

      $table->string('status', 12)->default('issued');   // issued | cancelled
      $table->timestamp('cancelled_at')->nullable();
      $table->unsignedBigInteger('cancelled_by')->nullable();
      $table->string('cancel_reason', 255)->nullable();
      $table->json('reversal_statement_ids')->nullable();

      $table->unsignedInteger('print_count')->default(0);
      $table->timestamp('last_printed_at')->nullable();
      $table->unsignedBigInteger('last_printed_by')->nullable();
      $table->timestamps();

      $table->unique(['school_id', 'sequence']);
      $table->unique(['school_id', 'number']);
      $table->unique('statement_id');
      $table->index(['school_id', 'paid_on']);
      $table->index(['school_id', 'status']);
      $table->index('student_id');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('receipts');
    Schema::dropIfExists('receipt_sequences');
  }
};
