<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One go at fixing + inspecting a remediation. Each round has its own
 * photos and a single terminal inspection row.
 */
class RemediationRound extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'round_no' => 'integer',
            'opened_at' => 'datetime',
            'inspected_at' => 'datetime',
        ];
    }

    public function remediation(): BelongsTo
    {
        return $this->belongsTo(Remediation::class);
    }

    /** @return HasMany<RemediationPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(RemediationPhoto::class);
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }
}
