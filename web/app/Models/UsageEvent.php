<?php

namespace App\Models;

use App\Enums\Usage\UsageEventKind;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One facts row for the usage view (W10). Not billing — the billing
 * decision is deferred (see docs/DECISIONS-LOG). Stores facts only.
 */
class UsageEvent extends Model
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
            'kind' => UsageEventKind::class,
            'occurred_at' => 'datetime',
            'meta' => 'array',
        ];
    }
}
