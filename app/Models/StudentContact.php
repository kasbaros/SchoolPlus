<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentContact extends Model
{
  use HasFactory;

  protected $fillable = [
    'school_id',
    'student_id',
    'contact_type',
    'recipient_phone',
    'recipient_email',
    'subject',
    'message',
    'status',
    'external_id',
    'metadata',
    'sent_at',
    'delivered_at',
    'read_at',
    'error_message',
    'sent_by',
  ];

  protected $casts = [
    'metadata' => 'array',
    'sent_at' => 'datetime',
    'delivered_at' => 'datetime',
    'read_at' => 'datetime',
  ];



  public function school(): BelongsTo
  {
    return $this->belongsTo(School::class);
  }

  public function student(): BelongsTo
  {
    return $this->belongsTo(Student::class);
  }

  public function sentBy(): BelongsTo
  {
    return $this->belongsTo(User::class, 'sent_by');
  }



  public function scopeForSchool($query, $schoolId)
  {
    return $query->where('school_id', $schoolId);
  }

  public function scopeForStudent($query, $studentId)
  {
    return $query->where('student_id', $studentId);
  }

  public function scopeByType($query, $type)
  {
    return $query->where('contact_type', $type);
  }

  public function scopeByStatus($query, $status)
  {
    return $query->where('status', $status);
  }

  public function scopeRecent($query, $days = 30)
  {
    return $query->where('created_at', '>=', now()->subDays($days));
  }



  public function getFormattedSentAtAttribute(): ?string
  {
    return $this->sent_at ? $this->sent_at->format('M d, Y H:i') : null;
  }

  public function getIsDeliveredAttribute(): bool
  {
    return in_array($this->status, ['delivered', 'read']);
  }

  public function getIsFailedAttribute(): bool
  {
    return $this->status === 'failed';
  }

  public function getResponseTimeAttribute(): ?int
  {
    if (!$this->sent_at || !$this->delivered_at) {
      return null;
    }

    return $this->sent_at->diffInSeconds($this->delivered_at);
  }



  public function markAsSent(string $externalId = null): bool
  {
    $this->status = 'sent';
    $this->sent_at = now();
    if ($externalId) {
      $this->external_id = $externalId;
    }

    return $this->save();
  }

  public function markAsDelivered(): bool
  {
    $this->status = 'delivered';
    $this->delivered_at = now();

    return $this->save();
  }

  public function markAsRead(): bool
  {
    $this->status = 'read';
    $this->read_at = now();

    return $this->save();
  }

  public function markAsFailed(string $errorMessage): bool
  {
    $this->status = 'failed';
    $this->error_message = $errorMessage;

    return $this->save();
  }
}
