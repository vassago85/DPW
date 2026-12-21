<?php

namespace App\Models;

use App\Enums\Audit\AuditMemberRole;
use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One user's role on one audit: lead_auditor, auditor, reviewer,
 * approver, inspector. area_ids narrows the auditor's scope to a
 * subset of the audit's areas.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $audit_id
 * @property string $user_id
 * @property AuditMemberRole $role
 * @property array<int, string>|null $area_ids
 */
class AuditMember extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'role' => AuditMemberRole::class,
            'area_ids' => 'array',
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
