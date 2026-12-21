<?php

namespace App\Models;

use App\Enums\Closeout\InspectionResult;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The inspector's verdict on one remediation round: accepted or
 * not_accepted (with reason). Signed off by sign_offs below.
 */
class Inspection extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'result' => InspectionResult::class,
            'inspected_at' => 'datetime',
        ];
    }

    public function remediationRound(): BelongsTo
    {
        return $this->belongsTo(RemediationRound::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}
