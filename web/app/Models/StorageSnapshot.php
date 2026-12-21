<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Daily storage usage snapshot per tenant (MinIO bytes, DB bytes).
 * Append-only.
 */
class StorageSnapshot extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $guarded = [];

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'as_of' => 'date',
            'photos_bytes' => 'integer',
            'reports_bytes' => 'integer',
            'db_bytes' => 'integer',
        ];
    }
}
