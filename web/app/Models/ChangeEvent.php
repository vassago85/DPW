<?php

namespace App\Models;

use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit log. Every write to syncable data lands here with
 * a chain hash so tampering is visible. dpw_app has SELECT only; the
 * revoke-grants migration enforces that at DB level. Never add
 * SoftDeletes, never add update methods: the chain is only valid if
 * the sequence is intact.
 *
 * Uses the migration's bigIncrements id and tz-aware timestamps; no
 * Eloquent timestamps automation because the table carries two time
 * columns (client_at, server_at) and server_at defaults via the DB.
 *
 * @property int $id
 * @property int $seq
 * @property string $tenant_id
 * @property string $audit_section_id
 * @property string $entity_type
 * @property string $entity_id
 * @property string|null $field
 * @property ChangeEventAction $action
 * @property array<string, mixed>|null $old_value
 * @property array<string, mixed>|null $new_value
 * @property string|null $user_id
 * @property string|null $device_id
 * @property ChangeEventSource $source
 * @property CarbonInterface|null $client_at
 * @property CarbonInterface $server_at
 * @property string|null $op_id
 * @property string|null $prev_hash
 * @property string $hash
 * @property array<string, mixed>|null $meta
 */
class ChangeEvent extends Model
{
    use BelongsToTenant;
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'seq' => 'integer',
            'action' => ChangeEventAction::class,
            'source' => ChangeEventSource::class,
            'old_value' => 'array',
            'new_value' => 'array',
            'meta' => 'array',
            'client_at' => 'datetime',
            'server_at' => 'datetime',
        ];
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
