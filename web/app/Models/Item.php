<?php

namespace App\Models;

use App\Enums\Audit\ItemCarryStatus;
use App\Enums\Audit\ItemStatus;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $audit_section_id
 * @property string $area_id
 * @property int $number
 * @property string|null $name
 * @property string|null $rating_id
 * @property array<int, string> $unit_ids
 * @property ItemStatus $status
 * @property ItemCarryStatus $carry_status
 * @property string $position
 * @property string $structure_key
 * @property int $version
 */
class Item extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => ItemStatus::class,
            'carry_status' => ItemCarryStatus::class,
            'unit_ids' => 'array',
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return BelongsTo<Rating, $this> */
    public function rating(): BelongsTo
    {
        return $this->belongsTo(Rating::class);
    }

    public function sourceItem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_item_id');
    }

    /** @return HasMany<ItemLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(ItemLine::class)->orderBy('position');
    }

    /** @return HasMany<Photo, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }
}
