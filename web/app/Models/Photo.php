<?php

namespace App\Models;

use App\Enums\Audit\PhotoAssignment;
use App\Enums\Audit\PhotoKind;
use App\Enums\Audit\PhotoUploadStatus;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A photo taken against an item or against an area (quick capture).
 * assignment governs which owner column is set; enforced by
 * photos_exactly_one_owner_ck. "discarded" is the review-reject state
 * (X3): the row stays but references the photo via the discard log.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string|null $item_id
 * @property string|null $area_id
 * @property string|null $audit_section_id
 * @property PhotoKind $kind
 * @property string $position
 * @property string $storage_key
 * @property string $sha256
 * @property int $width
 * @property int $height
 * @property string $mime
 * @property int $bytes
 * @property PhotoUploadStatus $upload_status
 * @property PhotoAssignment $assignment
 * @property string|null $source_photo_id
 */
class Photo extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'kind' => PhotoKind::class,
            'exif' => 'array',
            'upload_status' => PhotoUploadStatus::class,
            'assignment' => PhotoAssignment::class,
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function areaHint(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_hint_id');
    }

    public function sourcePhoto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_photo_id');
    }

    /** @return HasMany<Mark, $this> */
    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class)->orderBy('z');
    }
}
