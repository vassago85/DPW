<?php

namespace App\Models\Concerns;

use App\Support\Sync\Syncable;

/**
 * Base for the syncable audit-data rows: areas, items, item_lines,
 * photos, marks, comments, suggestions, remediations. Adds the Syncable
 * trait on top of TenantModel so every save stamps `version` from
 * dpw_seq.
 */
abstract class AuditSyncableModel extends TenantModel
{
    use Syncable;
}
