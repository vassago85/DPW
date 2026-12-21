<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A mill / line / unit within a section template. 15 by default.
 */
class Unit extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }

    public function sectionTemplate(): BelongsTo
    {
        return $this->belongsTo(SectionTemplate::class);
    }
}
