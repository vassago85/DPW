<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A client-side viewer (not a staff user). Signs in by email + one-time
 * code and can only read audits/sections they have an active grant to.
 */
class Viewer extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'last_signed_in_at' => 'datetime',
            'invited_at' => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }

    /** @return HasMany<ViewerGrant, $this> */
    public function grants(): HasMany
    {
        return $this->hasMany(ViewerGrant::class);
    }
}
