<?php

namespace App\Models;

use App\Enums\Library\PhraseCategory;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A finding or recommendation phrase from the library. Picked by
 * auditors on item lines (DOMAIN section 3.4, X2).
 */
class Phrase extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => PhraseCategory::class,
            'usage_count' => 'integer',
        ];
    }

    public function standardClause(): BelongsTo
    {
        return $this->belongsTo(StandardClause::class);
    }

    /** @return HasMany<PhrasePlaceholder, $this> */
    public function placeholders(): HasMany
    {
        return $this->hasMany(PhrasePlaceholder::class);
    }
}
