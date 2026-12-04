<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetupToken extends Model
{
  use HasFactory;

  protected $fillable = ['token', 'user_id', 'school_id', 'expires_at'];



  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }



  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }
}
