<?php

namespace App\Models;

use App\Enums\Audit\AuditBillingStatus;
use App\Enums\Audit\AuditStatus;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Audit extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'status' => AuditStatus::class,
            'billing_status' => AuditBillingStatus::class,
            'billing_first_published_at' => 'datetime',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function previousAudit(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_audit_id');
    }

    /** @return HasMany<AuditSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(AuditSection::class);
    }

    /** @return HasMany<AuditMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(AuditMember::class);
    }
}
