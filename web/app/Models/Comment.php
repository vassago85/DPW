<?php

namespace App\Models;

use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A review comment on an area, item, line, photo or mark. Polymorphic:
 * commentable_type + commentable_id address the subject.
 */
class Comment extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function commentable(): MorphTo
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
