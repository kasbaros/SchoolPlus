<?php

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use App\Models\FeeComponent;
use App\Models\Term;

class FinancialAidProgram extends Model
{
    use HasFactory;

    /**
     * Available aid types
     */
    public const TYPES = [
        'scholarship' => 'Scholarship',
        'bursary' => 'Bursary',
        'discount' => 'Discount',
        'waiver' => 'Fee Waiver',
        'sponsorship' => 'Sponsorship',
    ];

    /**
     * Type colors for UI
     */
    public const TYPE_COLORS = [
        'scholarship' => '#7c3aed',  // Purple
        'bursary' => '#2563eb',      // Blue
        'discount' => '#16a34a',     // Green
        'waiver' => '#ea580c',       // Orange
        'sponsorship' => '#0891b2',  // Cyan
    ];

    /**
     * Type icons (BoxIcons)
     */
    public const TYPE_ICONS = [
        'scholarship' => 'bx-trophy',
        'bursary' => 'bx-heart',
        'discount' => 'bx-purchase-tag',
        'waiver' => 'bx-badge-check',
        'sponsorship' => 'bx-donate-heart',
    ];

    /**
     * Source types
     */
    public const SOURCE_TYPES = [
        'school' => 'School-funded',
        'external' => 'External',
        'individual' => 'Individual Donor',
        'corporate' => 'Corporate Sponsor',
        'ngo' => 'NGO/Charity',
    ];

    /**
     * Coverage types
     */
    public const COVERAGE_TYPES = [
        'percentage' => 'Percentage of Fees',
        'fixed_amount' => 'Fixed Amount',
        'full' => 'Full Coverage (100%)',
        'specific_components' => 'Specific Components Only',
    ];

    protected $fillable = [
        'school_id',
        'name',
        'code',
        'description',
        'type',
        'source_type',
        'sponsor_name',
        'sponsor_id',
        'coverage_type',
        'coverage_value',
        'covered_components',
        'eligibility_criteria',
        'max_recipients',
        'budget_amount',
        'academic_year',
        'applicable_terms',
        'auto_apply',
        'requires_approval',
        'renewable',
        'auto_renew',
        'renewal_criteria',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'covered_components' => 'array',
        'eligibility_criteria' => 'array',
        'applicable_terms' => 'array',
        'renewal_criteria' => 'array',
        'coverage_value' => 'decimal:2',
        'budget_amount' => 'decimal:2',
        'max_recipients' => 'integer',
        'auto_apply' => 'boolean',
        'requires_approval' => 'boolean',
        'renewable' => 'boolean',
        'auto_renew' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new SchoolScope);
    }

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(FinancialAidSponsor::class, 'sponsor_id');
    }

    public function awards(): HasMany
    {
        return $this->hasMany(StudentFinancialAid::class);
    }

    public function activeAwards(): HasMany
    {
        return $this->awards()->where('status', 'active');
    }

    // =========================================================================
    // ACCESSORS
    // =========================================================================

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function getTypeColorAttribute(): string
    {
        return self::TYPE_COLORS[$this->type] ?? '#6b7280';
    }

    public function getTypeIconAttribute(): string
    {
        return self::TYPE_ICONS[$this->type] ?? 'bx-help-circle';
    }

    public function getSourceTypeLabelAttribute(): string
    {
        return self::SOURCE_TYPES[$this->source_type] ?? ucfirst($this->source_type);
    }

    public function getCoverageTypeLabelAttribute(): string
    {
        return self::COVERAGE_TYPES[$this->coverage_type] ?? ucfirst($this->coverage_type);
    }

    public function getCoverageDescriptionAttribute(): string
    {
        return match ($this->coverage_type) {
            'percentage' => self::formatPercent($this->coverage_value) . '% of fees',
            'fixed_amount' => 'UGX ' . number_format((float) $this->coverage_value) . ' per term',
            'full' => '100% coverage',
            'specific_components' => $this->covered_components
                ? implode(', ', array_map(fn ($c) => FeeComponent::TYPES[$c] ?? ucfirst((string) $c), $this->covered_components))
                : 'Selected components only',
            default => 'Custom coverage',
        };
    }

    public function getFormattedBudgetAttribute(): ?string
    {
        return $this->budget_amount ? 'UGX ' . number_format($this->budget_amount) : null;
    }

    /**
     * Get the sponsor display name (from linked sponsor or manual field)
     */
    public function getSponsorDisplayNameAttribute(): ?string
    {
        if ($this->sponsor) {
            return $this->sponsor->name;
        }
        return $this->sponsor_name;
    }

    /**
     * Check if this program is externally sponsored
     */
    public function getIsExternallySponsoredAttribute(): bool
    {
        return $this->sponsor_id !== null || $this->source_type !== 'school';
    }

    // =========================================================================
    // QUERY SCOPES
    // =========================================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeScholarships($query)
    {
        return $query->where('type', 'scholarship');
    }

    public function scopeBursaries($query)
    {
        return $query->where('type', 'bursary');
    }

    public function scopeDiscounts($query)
    {
        return $query->where('type', 'discount');
    }

    public function scopeAutoApply($query)
    {
        return $query->where('auto_apply', true);
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    /**
     * Calculate the aid amount for a given fee amount
     */
    public function calculateAidAmount(float $feeAmount, ?array $componentAmounts = null): float
    {
        return match ($this->coverage_type) {
            'percentage' => $feeAmount * ($this->coverage_value / 100),
            'fixed_amount' => min($this->coverage_value, $feeAmount),
            'full' => $feeAmount,
            'specific_components' => $this->calculateComponentCoverage($componentAmounts),
            default => 0,
        };
    }

    /**
     * Calculate coverage for specific components
     */
    protected function calculateComponentCoverage(?array $componentAmounts): float
    {
        if (!$componentAmounts || !$this->covered_components) {
            return 0;
        }

        $total = 0;
        foreach ($this->covered_components as $componentType) {
            if (isset($componentAmounts[$componentType])) {
                $total += $componentAmounts[$componentType];
            }
        }

        return $total;
    }

    /**
     * Check if this program can accept more recipients
     */
    public function canAcceptMoreRecipients(): bool
    {
        if (!$this->max_recipients) {
            return true;
        }

        return $this->committedRecipientsCount() < $this->max_recipients;
    }

    /** Statuses that hold a recipient slot (pending/approved awards are on their way to active). */
    public const SLOT_STATUSES = ['pending', 'approved', 'active'];

    /** Awards that count against max_recipients. */
    public function committedRecipientsCount(): int
    {
        return $this->awards()->whereIn('status', self::SLOT_STATUSES)->count();
    }

    /** True once any non-reversed money has gone out under this program. */
    public function hasDisbursements(): bool
    {
        return $this->awards()
            ->join('financial_aid_disbursements', 'student_financial_aid.id', '=', 'financial_aid_disbursements.student_financial_aid_id')
            ->where('financial_aid_disbursements.is_reversed', false)
            ->exists();
    }

    /** True when the program may be used for the given term (null applicable_terms/academic_year = ongoing). */
    public function coversTerm(?Term $term): bool
    {
        if (!$term) {
            return true;
        }
        if (!empty($this->applicable_terms)) {
            return in_array((int) $term->id, array_map('intval', $this->applicable_terms), true);
        }
        if ($this->academic_year) {
            return (string) $term->academic_year === (string) $this->academic_year;
        }
        return true;
    }

    /** "50" / "12.5" without trailing zeros. */
    public static function formatPercent($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    /**
     * Get remaining budget
     */
    public function getRemainingBudgetAttribute(): ?float
    {
        if (!$this->budget_amount) {
            return null;
        }

        $totalDisbursed = $this->awards()
            ->join('financial_aid_disbursements', 'student_financial_aid.id', '=', 'financial_aid_disbursements.student_financial_aid_id')
            ->where('financial_aid_disbursements.is_reversed', false)
            ->sum('financial_aid_disbursements.amount');

        return $this->budget_amount - $totalDisbursed;
    }

    /**
     * Get utilization statistics
     */
    public function getUtilizationStats(): array
    {
        $totalAwards = $this->awards()->count();
        $activeAwards = $this->activeAwards()->count();
        
        $totalDisbursed = $this->awards()
            ->join('financial_aid_disbursements', 'student_financial_aid.id', '=', 'financial_aid_disbursements.student_financial_aid_id')
            ->where('financial_aid_disbursements.is_reversed', false)
            ->sum('financial_aid_disbursements.amount');

        return [
            'total_awards' => $totalAwards,
            'active_awards' => $activeAwards,
            'total_disbursed' => $totalDisbursed,
            'formatted_disbursed' => 'UGX ' . number_format($totalDisbursed),
            'budget_amount' => $this->budget_amount,
            'remaining_budget' => $this->remaining_budget,
            'utilization_percentage' => $this->budget_amount 
                ? round(($totalDisbursed / $this->budget_amount) * 100, 1) 
                : null,
        ];
    }

    /**
     * Get type options for dropdowns
     */
    public static function getTypeOptions(): array
    {
        return self::TYPES;
    }

    /**
     * Get source type options for dropdowns
     */
    public static function getSourceTypeOptions(): array
    {
        return self::SOURCE_TYPES;
    }

    /**
     * Get coverage type options for dropdowns
     */
    public static function getCoverageTypeOptions(): array
    {
        return self::COVERAGE_TYPES;
    }
}
