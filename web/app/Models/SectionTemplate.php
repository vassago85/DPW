<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reusable "Section C" template (per site). Carries its unit label
 * terminology — some sites say "mills", others say "lines".
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string|null $unit_label_singular
 * @property string|null $unit_label_plural
 */
class SectionTemplate extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'default_area_names' => 'array',
            'cross_refs' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return HasMany<Unit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /** @return HasMany<AuditSection, $this> */
    public function auditSections(): HasMany
    {
        return $this->hasMany(AuditSection::class);
    }
}
