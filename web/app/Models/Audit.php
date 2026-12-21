<?php

namespace App\Models;

use App\Enums\Audit\AuditBillingStatus;
use App\Enums\Audit\AuditStatus;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $client_id
 * @property string $site_id
 * @property string $name
 * @property int $year
 * @property AuditStatus $status
 * @property AuditBillingStatus $billing_status
 * @property string|null $previous_audit_id
 * @property Carbon|null $billing_first_published_at
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property-read Client $client
 * @property-read Site $site
 * @property-read Audit|null $previousAudit
 */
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

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return BelongsTo<self, $this> */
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
