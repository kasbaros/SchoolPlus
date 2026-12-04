<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SetupProgress extends Model
{
  use HasFactory;



  protected $fillable = [
    'school_id',
    'setup_assistant_id',
    'students_uploaded',
    'classes_created',
    'terms_setup',
    'fees_structure_setup',
    'last_activity',
    'expires_at',
    'completed_at',
    'completion_method',
  ];



  protected $casts = [
    'students_uploaded' => 'boolean',
    'classes_created' => 'boolean',
    'terms_setup' => 'boolean',
    'fees_structure_setup' => 'boolean',
    'last_activity' => 'datetime',
    'expires_at' => 'datetime',
    'completed_at' => 'datetime',
  ];



  public function school()
  {
    return $this->belongsTo(School::class);
  }



  public function setupAssistant()
  {
    return $this->belongsTo(User::class, 'setup_assistant_id');
  }



  public function getCompletionPercentageAttribute(): int
  {
    $total = 4;
    $completed = 0;

    if ($this->students_uploaded) $completed++;
    if ($this->classes_created) $completed++;
    if ($this->terms_setup) $completed++;
    if ($this->fees_structure_setup) $completed++;

    return (int)(($completed / $total) * 100);
  }



  public function allTasksComplete(): bool
  {
    return $this->students_uploaded &&
      $this->classes_created &&
      $this->terms_setup &&
      $this->fees_structure_setup;
  }



  public function isInactiveFor(int $days = 3): bool
  {
    return $this->last_activity->addDays($days)->isPast();
  }



  public function getRemainingTimeAttribute(): string
  {
    if ($this->hasExpired()) {
      return 'Expired';
    }

    $now = Carbon::now();
    $diff = $now->diffForHumans($this->expires_at, true);

    return $diff;
  }



  public function hasExpired(): bool
  {
    return $this->expires_at->isPast();
  }

  public function getPendingTasks(): array
  {
    $tasks = [];
    if (!$this->students_uploaded) $tasks[] = 'Upload Students';
    if (!$this->classes_created) $tasks[] = 'Create Classes';
    if (!$this->terms_setup) $tasks[] = 'Setup Terms';
    if (!$this->fees_structure_setup) $tasks[] = 'Setup Fees Structure';
    return $tasks;
  }
}
