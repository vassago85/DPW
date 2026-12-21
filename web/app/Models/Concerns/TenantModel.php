<?php

namespace App\Models\Concerns;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Base for any tenant-scoped model that does NOT participate in sync
 * (versioning via dpw_seq). Admin, library and lookup tables use this
 * — ratings, phrases, clients, sites, devices, viewers, close-out
 * metadata, etc.
 *
 * Syncable audit data (areas, items, item_lines, photos, marks,
 * comments, suggestions, remediations) extends AuditSyncableModel
 * instead.
 */
abstract class TenantModel extends Model
{
    use BelongsToTenant;
    use HasUuids;
    use SoftDeletes;

    protected $guarded = [];
}
