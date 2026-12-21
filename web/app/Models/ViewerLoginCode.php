<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One short-lived one-time code sent to a viewer by email. Rate limited
 * and expiring (W5). Hash-only stored; raw code never written.
 */
class ViewerLoginCode extends TenantModel
{
    use HasFactory;

    protected $hidden = [
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class);
    }
}
