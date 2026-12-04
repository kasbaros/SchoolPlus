<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the sponsor_contributions table to track money received
     * from sponsors. This includes both commitments (pledges) and actual
     * payments received.
     */
    public function up(): void
    {
        Schema::create('sponsor_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('sponsor_id')
                ->constrained('financial_aid_sponsors')
                ->onDelete('cascade');
            
            // Optional: Link to specific program this contribution is for
            $table->foreignId('financial_aid_program_id')
                ->nullable()
                ->constrained('financial_aid_programs')
                ->nullOnDelete()
                ->comment('Optional: specific program this funds');
            
            // Contribution Type
            $table->enum('contribution_type', ['commitment', 'payment'])
                ->comment('commitment = pledge/promise, payment = actual money received');
            
            // Amount
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('UGX');
            $table->date('contribution_date');
            
            // Payment Details (for actual payments)
            $table->enum('payment_method', [
                'bank_transfer',
                'cheque',
                'cash',
                'mobile_money',
                'other'
            ])->nullable();
            $table->string('reference_number', 100)->nullable()
                ->comment('Bank reference, cheque number, etc.');
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            
            // Period this contribution covers
            $table->string('academic_year', 9)->nullable();
            $table->foreignId('term_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            
            // Documentation
            $table->string('receipt_number', 100)->nullable();
            $table->string('attachment_path')->nullable()
                ->comment('Path to scanned receipt, letter, or MOU');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            
            // For commitments: track if fulfilled
            $table->boolean('is_fulfilled')->default(false)
                ->comment('For commitments: has this been fully received?');
            $table->decimal('fulfilled_amount', 15, 2)->default(0)
                ->comment('For commitments: how much has been received against this');
            
            // Audit
            $table->foreignId('received_by')
                ->constrained('users')
                ->onDelete('cascade');
            $table->timestamps();
            
            // Indexes
            $table->index(['school_id', 'sponsor_id'], 'sc_school_sponsor_idx');
            $table->index(['sponsor_id', 'contribution_type'], 'sc_sponsor_type_idx');
            $table->index(['school_id', 'contribution_date'], 'sc_school_date_idx');
            $table->index(['school_id', 'academic_year'], 'sc_school_year_idx');
            $table->index('contribution_type', 'sc_type_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsor_contributions');
    }
};
