<?php

namespace App\Models;

use App\Enums\Audit\AreaOrigin;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One area in one audit_section. parent_id references another area in
 * the same section (sub-area), enforced one-level by the
 * dpw_areas_one_level DB trigger.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $audit_section_id
 * @property string|null $parent_id
 * @property int $number
 * @property string $name
 * @property string $position
 * @property AreaOrigin $origin
 * @property int $version
 */
class Area extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'origin' => AreaOrigin::class,
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function sourceArea(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_area_id');
    }

    /** @return HasMany<Item, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /** @return HasMany<Photo, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }
}
