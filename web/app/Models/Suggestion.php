<?php

namespace App\Models;

use App\Enums\Audit\SuggestionStatus;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A reviewer's proposed edit on an area, item, line, photo or mark.
 * target names the field path. status: pending, accepted, declined.
 */
class Suggestion extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => SuggestionStatus::class,
            'proposed_value' => 'array',
            'current_value' => 'array',
            'resolved_at' => 'datetime',
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function suggestable(): MorphTo
    {
        return $this->morphTo();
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
