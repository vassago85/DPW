<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * AAA / A / B / OK rows used on items. Per tenant so each tenant can
 * tune its own wording and the "escalate on close-out" flag (X4).
 *
 * @property string $id
 * @property string $code
 * @property string $label
 * @property string|null $colour
 */
class Rating extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'severity_order' => 'integer',
            'in_table_a' => 'boolean',
            'needs_photo' => 'boolean',
            'escalate' => 'boolean',
        ];
    }
}
