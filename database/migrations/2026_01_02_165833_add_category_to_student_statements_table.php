<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds a category column to student_statements for better classification
     * of transaction types (payments, scholarships, bursaries, etc.)
     */
    public function up(): void
    {
        Schema::table('student_statements', function (Blueprint $table) {
            $table->string('category', 50)
                ->default('other')
                ->after('transaction_type')
                ->comment('Transaction category: fee_charge, payment, scholarship, bursary, discount, waiver, sponsorship, refund, adjustment, carried_forward, other');
            
            // Add index for reporting queries
            $table->index(['school_id', 'category', 'term_id'], 'statements_school_category_term_idx');
        });

        // Update existing records based on current patterns
        // Debits are typically fee charges, credits are typically payments
        DB::statement("
            UPDATE student_statements 
            SET category = CASE 
                WHEN transaction_type = 'debit' AND (reference LIKE '%TERM_FEES%' OR reference LIKE '%FEES_CHARGE%' OR description LIKE '%Term fees%') THEN 'fee_charge'
                WHEN transaction_type = 'debit' AND (reference LIKE '%BULK_FEES_ADJUSTMENT%' OR reference LIKE '%BULK_ADJUSTMENT%') THEN 'adjustment'
                WHEN transaction_type = 'debit' AND reference LIKE '%CARRIED_FORWARD%' THEN 'carried_forward'
                WHEN transaction_type = 'credit' AND (reference LIKE '%PAYMENT%' OR description LIKE '%Payment%') THEN 'payment'
                WHEN transaction_type = 'credit' AND (reference LIKE '%BULK_FEES_ADJUSTMENT%' OR reference LIKE '%BULK_ADJUSTMENT%') THEN 'adjustment'
                WHEN transaction_type = 'credit' AND reference LIKE '%EXCESS%' THEN 'payment'
                WHEN transaction_type = 'debit' THEN 'fee_charge'
                WHEN transaction_type = 'credit' THEN 'payment'
                ELSE 'other'
            END
            WHERE category = 'other' OR category IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_statements', function (Blueprint $table) {
            $table->dropIndex('statements_school_category_term_idx');
            $table->dropColumn('category');
        });
    }
};
