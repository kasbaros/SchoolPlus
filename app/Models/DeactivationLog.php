<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeactivationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_type',
        'entity_id',
        'entity_name',
        'action',
        'reason',
        'metadata',
        'performed_by',
        'performed_by_name',
        'performed_at',
        'school_id'
    ];

    protected $casts = [
        'metadata' => 'array',
        'performed_at' => 'datetime'
    ];

    /**
     * Get the user who performed the action
     */
    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * Get the school associated with this log
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Scope to filter by entity type
     */
    public function scopeForEntityType($query, string $entityType)
    {
        return $query->where('entity_type', $entityType);
    }

    /**
     * Scope to filter by entity
     */
    public function scopeForEntity($query, string $entityType, int $entityId)
    {
        return $query->where('entity_type', $entityType)->where('entity_id', $entityId);
    }

    /**
     * Scope to filter by action
     */
    public function scopeForAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to filter by date range
     */
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('performed_at', [$startDate, $endDate]);
    }

    /**
     * Create a deactivation log entry
     */
    public static function logDeactivation(
        string $entityType,
        int $entityId,
        string $entityName,
        string $reason = null,
        array $metadata = null
    ): self {
        return self::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_name' => $entityName,
            'action' => 'deactivate',
            'reason' => $reason,
            'metadata' => $metadata,
            'performed_by' => auth()->id(),
            'performed_by_name' => auth()->user()->name ?? 'System',
            'performed_at' => now(),
            'school_id' => auth()->user()->school_id ?? 1
        ]);
    }

    /**
     * Create a reactivation log entry
     */
    public static function logReactivation(
        string $entityType,
        int $entityId,
        string $entityName,
        string $reason = null,
        array $metadata = null
    ): self {
        return self::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_name' => $entityName,
            'action' => 'reactivate',
            'reason' => $reason,
            'metadata' => $metadata,
            'performed_by' => auth()->id(),
            'performed_by_name' => auth()->user()->name ?? 'System',
            'performed_at' => now(),
            'school_id' => auth()->user()->school_id ?? 1
        ]);
    }
}
