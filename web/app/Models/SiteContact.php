<?php

namespace App\Models;

use App\Enums\People\SiteContactRole;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A contact person at a site. notify_escalations toggles whether they
 * receive escalation emails for rated items (X4).
 */
class SiteContact extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'role' => SiteContactRole::class,
            'notify' => 'boolean',
            'notify_escalations' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
