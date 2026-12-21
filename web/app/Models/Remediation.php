<?php

namespace App\Models;

use App\Enums\Closeout\RemediationFixType;
use App\Enums\Closeout\RemediationStatus;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Follow-up work generated when a rated item gets closed-out (AAA or A
 * by default). Rounds attached below for each inspection attempt.
 * Syncable so the inspector's phone can carry rounds offline (DOMAIN
 * section 3.6, section 5).
 */
class Remediation extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'fix_type' => RemediationFixType::class,
            'status' => RemediationStatus::class,
            'target_date' => 'date',
            'closed_at' => 'datetime',
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function assignedSubcontractor(): BelongsTo
    {
        return $this->belongsTo(Subcontractor::class, 'assigned_subcontractor_id');
    }

    /** @return HasMany<RemediationRound, $this> */
    public function rounds(): HasMany
    {
        return $this->hasMany(RemediationRound::class)->orderBy('round_no');
    }
}
