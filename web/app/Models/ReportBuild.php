<?php

namespace App\Models;

use App\Enums\Publishing\ReportBuildKind;
use App\Enums\Publishing\ReportBuildStatus;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Horizon job that renders a PDF, Word or snapshot JSON for a
 * report_version. Multiple builds per version is normal (one kind
 * each, retries on failure).
 */
class ReportBuild extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'kind' => ReportBuildKind::class,
            'status' => ReportBuildStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'bytes' => 'integer',
        ];
    }

    public function reportVersion(): BelongsTo
    {
        return $this->belongsTo(ReportVersion::class);
    }
}
