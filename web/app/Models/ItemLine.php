<?php

namespace App\Models;

use App\Enums\Audit\ItemLineType;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One finding, recommendation or free note on an item. Stores both the
 * resolved text (after placeholder fill-in) and a reference back to the
 * library phrase it came from so counts and trends work.
 */
class ItemLine extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => ItemLineType::class,
            'placeholder_values' => 'array',
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function phrase(): BelongsTo
    {
        return $this->belongsTo(Phrase::class);
    }

    public function photoRef(): BelongsTo
    {
        return $this->belongsTo(Photo::class, 'photo_ref_id');
    }
}
