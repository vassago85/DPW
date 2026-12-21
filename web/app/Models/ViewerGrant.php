<?php

namespace App\Models;

use App\Enums\Access\ViewerGrantScope;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One viewer's access to one audit (and optionally one section).
 * scope=section grants read on everything in the section (drafts and
 * published); scope=published_only grants read on published reports
 * only.
 */
class ViewerGrant extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'scope' => ViewerGrantScope::class,
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class);
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class);
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }
}
