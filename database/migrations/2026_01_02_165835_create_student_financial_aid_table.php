<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the student_financial_aid table to track financial aid awards
     * given to individual students (scholarships, bursaries, discounts, etc.)
     */
    public function up(): void
    {
        Schema::create('student_financial_aid', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('financial_aid_program_id')
                ->nullable()
                ->constrained('financial_aid_programs')
                ->nullOnDelete()
                ->comment('NULL for ad-hoc/custom awards not linked to a program');
            
            // Award Details
            $table->string('name')->comment('Award name - copied from program or custom');
            $table->enum('type', ['scholarship', 'bursary', 'discount', 'waiver', 'sponsorship']);
            
            // Coverage (can override program defaults)
            $table->enum('coverage_type', ['percentage', 'fixed_amount', 'full', 'specific_components']);
            $table->decimal('coverage_value', 10, 2)->nullable();
            $table->json('covered_components')->nullable()
                ->comment('Component types/IDs covered. NULL = all');
            
            // Amounts
            $table->decimal('awarded_amount', 15, 2)->nullable()
                ->comment('Total calculated award amount');
            $table->decimal('applied_amount', 15, 2)->default(0)
                ->comment('Amount already applied to student fees');
            
            // Term Scope
            $table->json('applicable_terms')->nullable()
                ->comment('Array of term IDs. NULL = all active terms');
            $table->foreignId('start_term_id')
                ->nullable()
                ->constrained('terms')
                ->nullOnDelete();
            $table->foreignId('end_term_id')
                ->nullable()
                ->constrained('terms')
                ->nullOnDelete();
            
            // Status & Workflow
            $table->enum('status', [
                'pending',      // Awaiting approval
                'approved',     // Approved but not yet active
                'active',       // Currently active
                'suspended',    // Temporarily suspended
                'completed',    // Successfully completed
                'revoked',      // Revoked/cancelled
                'expired'       // Expired naturally
            ])->default('pending');
            
            $table->boolean('auto_apply')->default(false)
                ->comment('Auto-apply to fee charges when active');
            
            // Renewal Settings
            $table->boolean('renewable')->default(false);
            $table->boolean('auto_renew')->default(false);
            $table->json('renewal_criteria')->nullable();
            $table->date('last_renewal_date')->nullable();
            $table->date('next_renewal_date')->nullable();
            
            // Important Dates
            $table->date('award_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('expiry_date')->nullable();
            
            // Approval
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Conditions
            $table->text('conditions')->nullable()
                ->comment('Human-readable conditions for this award');
            $table->boolean('conditions_met')->default(true);
            $table->date('last_review_date')->nullable();
            $table->date('next_review_date')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            
            // Audit
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            // Indexes
            $table->index(['school_id', 'student_id'], 'sfa_school_student_idx');
            $table->index(['student_id', 'status'], 'sfa_student_status_idx');
            $table->index(['school_id', 'status'], 'sfa_school_status_idx');
            $table->index(['school_id', 'type'], 'sfa_school_type_idx');
            $table->index('financial_aid_program_id', 'sfa_program_idx');
            $table->index(['status', 'auto_apply'], 'sfa_status_autoapply_idx');
            $table->index(['status', 'auto_renew', 'next_renewal_date'], 'sfa_renewal_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_financial_aid');
    }
};
