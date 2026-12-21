<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Multipart S3 upload state for one photo. The device drives the
 * upload directly to MinIO; this row tracks progress for retry and
 * the "pending upload" badge on the audit list.
 */
class PhotoUploadSession extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'parts_total' => 'integer',
            'parts_uploaded' => 'integer',
            'last_activity_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
