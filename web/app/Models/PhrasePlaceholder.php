<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A fill-in slot (e.g. {{quantity}}) on a library phrase.
 */
class PhrasePlaceholder extends TenantModel
{
    use HasFactory;

    public function phrase(): BelongsTo
    {
        return $this->belongsTo(Phrase::class);
    }
}
