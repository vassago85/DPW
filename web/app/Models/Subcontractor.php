<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subcontractor extends TenantModel
{
    use HasFactory;

    /** @return HasMany<Remediation, $this> */
    public function remediations(): HasMany
    {
        return $this->hasMany(Remediation::class, 'assigned_subcontractor_id');
    }
}
