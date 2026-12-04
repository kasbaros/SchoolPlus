<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the financial_aid_sponsors table to track external funders
     * like NGOs (Mastercard Foundation), corporations, government programs,
     * religious organizations, and individual donors.
     */
    public function up(): void
    {
        Schema::create('financial_aid_sponsors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            
            // Basic Info
            $table->string('name');
            $table->string('code', 50)->nullable()->comment('Short code like MCF, UNICEF');
            $table->enum('type', [
                'individual',
                'organization', 
                'government',
                'ngo',
                'corporate',
                'religious',
                'other'
            ])->default('organization');
            
            // Contact Information
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->text('address')->nullable();
            
            // Financial Summary (denormalized for quick dashboard access)
            // These are updated via triggers or application logic
            $table->decimal('total_committed', 15, 2)->default(0)
                ->comment('Total amount pledged/committed by sponsor');
            $table->decimal('total_received', 15, 2)->default(0)
                ->comment('Total amount actually received from sponsor');
            $table->decimal('total_allocated', 15, 2)->default(0)
                ->comment('Total amount assigned to student awards');
            $table->decimal('total_disbursed', 15, 2)->default(0)
                ->comment('Total amount applied to student fees');
            
            // Contract/Agreement Details
            $table->date('agreement_start_date')->nullable();
            $table->date('agreement_end_date')->nullable();
            $table->string('agreement_reference')->nullable()
                ->comment('MOU or contract reference number');
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            
            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            // Indexes
            $table->index(['school_id', 'is_active'], 'fas_school_active_idx');
            $table->index(['school_id', 'type'], 'fas_school_type_idx');
            $table->unique(['school_id', 'code'], 'fas_school_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_aid_sponsors');
    }
};
