<?php

namespace App\Models;

use App\Enums\History\ConflictStatus;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Same-field merge conflict between two devices or between a device
 * and a web edit. Carries both candidate values and the context for
 * the resolver UI (W6, section 6 of the web prompt).
 */
class Conflict extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'value_a' => 'array',
            'value_b' => 'array',
            'status' => ConflictStatus::class,
            'resolved_at' => 'datetime',
            'detected_at' => 'datetime',
        ];
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
