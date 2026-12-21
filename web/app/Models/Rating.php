<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * AAA / A / B / OK rows used on items. Per tenant so each tenant can
 * tune its own wording and the "escalate on close-out" flag (X4).
 */
class Rating extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'triggers_remediation' => 'boolean',
            'escalate' => 'boolean',
        ];
    }
}
