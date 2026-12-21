<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A fix-progress photo attached to one remediation round. Not the same
 * table as audit photos; kept separate because the workflow and ACLs
 * differ (subcontractor + inspector only, not reviewers).
 */
class RemediationPhoto extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
        ];
    }

    public function remediationRound(): BelongsTo
    {
        return $this->belongsTo(RemediationRound::class);
    }
}
