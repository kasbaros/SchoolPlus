<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the financial_aid_programs table to store scholarship, bursary,
     * discount, and other financial aid program templates at the school level.
     */
    public function up(): void
    {
        Schema::create('financial_aid_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            
            // Basic Info
            $table->string('name');
            $table->string('code', 50)->nullable()->comment('Short code like ACAD-SCHOL, STAFF-DISC');
            $table->text('description')->nullable();
            
            // Type Classification
            $table->enum('type', ['scholarship', 'bursary', 'discount', 'waiver', 'sponsorship']);
            $table->enum('source_type', ['school', 'external', 'individual', 'corporate', 'ngo'])
                ->default('school')
                ->comment('Who provides the funding');
            $table->string('sponsor_name')->nullable()->comment('Name of external sponsor if applicable');
            $table->foreignId('sponsor_id')
                ->nullable()
                ->constrained('financial_aid_sponsors')
                ->nullOnDelete()
                ->comment('Link to sponsor entity for tracking');
            
            // Coverage Rules
            $table->enum('coverage_type', ['percentage', 'fixed_amount', 'full', 'specific_components'])
                ->comment('How the aid amount is calculated');
            $table->decimal('coverage_value', 10, 2)->nullable()
                ->comment('Percentage (0-100) or fixed amount depending on coverage_type');
            $table->json('covered_components')->nullable()
                ->comment('Array of component types or IDs this aid covers. NULL means all components');
            
            // Eligibility & Limits
            $table->json('eligibility_criteria')->nullable()
                ->comment('JSON criteria like {min_average: 75, student_types: ["boarder"]}');
            $table->unsignedInteger('max_recipients')->nullable()
                ->comment('Maximum number of students who can receive this aid');
            $table->decimal('budget_amount', 15, 2)->nullable()
                ->comment('Total budget allocated for this program');
            
            // Term Applicability
            $table->string('academic_year', 9)->nullable()->comment('e.g., 2025/2026. NULL for ongoing');
            $table->json('applicable_terms')->nullable()
                ->comment('Specific term IDs this applies to. NULL means all terms');
            
            // Application Settings
            $table->boolean('auto_apply')->default(false)
                ->comment('Automatically apply when fees are charged');
            $table->boolean('requires_approval')->default(true)
                ->comment('Require admin approval before activation');
            
            // Renewal Settings
            $table->boolean('renewable')->default(false)
                ->comment('Can this aid be renewed for subsequent terms');
            $table->boolean('auto_renew')->default(false)
                ->comment('Automatically renew if criteria met');
            $table->json('renewal_criteria')->nullable()
                ->comment('Criteria for renewal: {min_attendance: 80, min_average: 60}');
            
            // Status
            $table->boolean('is_active')->default(true);
            
            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            // Indexes
            $table->index(['school_id', 'type'], 'fap_school_type_idx');
            $table->index(['school_id', 'is_active'], 'fap_school_active_idx');
            $table->index('sponsor_id', 'fap_sponsor_idx');
            $table->unique(['school_id', 'code'], 'fap_school_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_aid_programs');
    }
};
