<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One row per school: whether fees post to the general ledger, from when, and to which accounts. */
class GlSetting extends Model
{
  protected $primaryKey = 'school_id';
  public $incrementing = false;
  protected $guarded = [];

  protected $casts = [
    'enabled' => 'boolean',
    'start_date' => 'date',
    'accounts' => 'array',
    'enabled_at' => 'datetime',
    'last_swept_at' => 'datetime',
  ];

  public function openingEntry(): BelongsTo
  {
    return $this->belongsTo(JournalEntry::class, 'opening_entry_id')->withoutGlobalScopes();
  }
}
