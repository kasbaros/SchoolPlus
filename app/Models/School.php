<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class School extends Model
{
  use HasFactory;

  protected $fillable = [
    'msacco_number',
    'email',
    'school_type',
    'name',
    'address',
    'levels',
    'prefix',
    'is_active',
    'type'
  ];

  protected $casts = [
    'levels' => 'array',
    'brand_updated_at' => 'datetime',
    'report_card_settings' => 'array',
  ];

  protected $attributes = [
    'address' => 'N/A',
  ];

  /** Public URL of the school's badge, or null. */
  public function getLogoUrlAttribute(): ?string
  {
    return $this->logo ? asset('storage/' . $this->logo) : null;
  }

  protected static function booted(): void
  {
    static::creating(function ($school) {
      if (is_null($school->address)) {
        $school->address = 'N/A';
      }
    });
  }

  public function users(): HasMany
  {
    return $this->hasMany(User::class);
  }

  public function students(): HasMany
  {
    return $this->hasMany(Student::class);
  }

  public function classes(): HasMany
  {
    return $this->hasMany(Classes::class);
  }

  public function terms(): HasMany
  {
    return $this->hasMany(Term::class);
  }

  public function feesStructures(): HasMany
  {
    return $this->hasMany(FeesStructure::class);
  }

  public function studentMedicalRecords(): HasMany
  {
    return $this->hasMany(StudentMedicalRecord::class);
  }

  public function studentTransportRecords(): HasMany
  {
    return $this->hasMany(StudentTransportRecord::class);
  }

  public function feesAdjustments(): HasMany
  {
    return $this->hasMany(FeesAdjustment::class, 'school_id');
  }

  public function feeSettings(): HasOne
  {
    return $this->hasOne(SchoolFeeSetting::class);
  }

  // =========================================================================
  // FINANCIAL AID RELATIONSHIPS
  // =========================================================================

  /**
   * Get active financial aid programs
   */
  public function activeFinancialAidPrograms(): HasMany
  {
    return $this->financialAidPrograms()->where('is_active', true);
  }

  /**
   * Get all financial aid programs for this school
   */
  public function financialAidPrograms(): HasMany
  {
    return $this->hasMany(FinancialAidProgram::class);
  }

  /**
   * Get all student financial aid awards
   */
  public function studentFinancialAid(): HasMany
  {
    return $this->hasMany(StudentFinancialAid::class);
  }

  /**
   * Get all financial aid disbursements
   */
  public function financialAidDisbursements(): HasMany
  {
    return $this->hasMany(FinancialAidDisbursement::class);
  }

  /**
   * Get active financial aid sponsors
   */
  public function activeFinancialAidSponsors(): HasMany
  {
    return $this->financialAidSponsors()->where('is_active', true);
  }

  /**
   * Get all financial aid sponsors
   */
  public function financialAidSponsors(): HasMany
  {
    return $this->hasMany(FinancialAidSponsor::class);
  }

  /**
   * Get all sponsor contributions
   */
  public function sponsorContributions(): HasMany
  {
    return $this->hasMany(SponsorContribution::class);
  }

}
