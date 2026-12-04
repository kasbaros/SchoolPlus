<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the financial_aid_disbursements table to track each application
     * of financial aid to a student's account. Each disbursement links to a
     * student_statements record (the actual credit entry).
     */
    public function up(): void
    {
        Schema::create('financial_aid_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_financial_aid_id')
                ->constrained('student_financial_aid')
                ->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('term_id')->constrained()->onDelete('cascade');
            
            // Link to the actual statement entry (credit)
            $table->foreignId('student_statement_id')
                ->constrained('student_statements')
                ->onDelete('cascade')
                ->comment('The credit entry in student_statements');
            
            // Amount & Component
            $table->decimal('amount', 15, 2);
            $table->foreignId('fee_component_id')
                ->nullable()
                ->constrained('fee_components')
                ->nullOnDelete()
                ->comment('Specific component this was applied to, if applicable');
            
            // Details
            $table->date('disbursement_date');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            
            // Reversal Tracking
            $table->boolean('is_reversed')->default(false);
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('reversal_reason')->nullable();
            $table->foreignId('reversal_statement_id')
                ->nullable()
                ->constrained('student_statements')
                ->nullOnDelete()
                ->comment('The debit entry created when reversing');
            
            // Audit
            $table->foreignId('disbursed_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            // Indexes
            $table->index('student_financial_aid_id', 'fad_aid_idx');
            $table->index(['student_id', 'term_id'], 'fad_student_term_idx');
            $table->index('student_statement_id', 'fad_statement_idx');
            $table->index(['school_id', 'term_id'], 'fad_school_term_idx');
            $table->index(['school_id', 'disbursement_date'], 'fad_school_date_idx');
            $table->index('is_reversed', 'fad_reversed_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_aid_disbursements');
    }
};
