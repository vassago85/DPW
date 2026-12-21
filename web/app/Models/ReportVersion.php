<?php

namespace App\Models;

use App\Enums\Publishing\ReportVersionStatus;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One published snapshot of an audit_section. Stored PDF, Word and
 * snapshot JSON are immutable once status = published. Corrections
 * open a new version row with a reason.
 */
class ReportVersion extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => ReportVersionStatus::class,
            'published_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** @return HasMany<ReportBuild, $this> */
    public function builds(): HasMany
    {
        return $this->hasMany(ReportBuild::class);
    }
}
