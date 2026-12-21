<?php

namespace App\Models;

use App\Enums\Audit\AuditSectionStatus;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $audit_id
 * @property string $section_template_id
 * @property string|null $lead_user_id
 * @property AuditSectionStatus $status
 * @property int $current_revision
 * @property string|null $source_section_id
 * @property-read SectionTemplate|null $sectionTemplate
 * @property-read Audit $audit
 */
class AuditSection extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => AuditSectionStatus::class,
            'current_revision' => 'integer',
        ];
    }

    /** @return BelongsTo<Audit, $this> */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class);
    }

    /** @return BelongsTo<SectionTemplate, $this> */
    public function sectionTemplate(): BelongsTo
    {
        return $this->belongsTo(SectionTemplate::class);
    }

    public function sourceSection(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_section_id');
    }

    /** @return HasMany<Area, $this> */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }
}
