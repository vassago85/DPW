<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StandardClause extends TenantModel
{
    use HasFactory;

    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    /** @return HasMany<Phrase, $this> */
    public function phrases(): HasMany
    {
        return $this->hasMany(Phrase::class);
    }
}
