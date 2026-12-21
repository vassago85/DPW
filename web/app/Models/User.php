<?php

namespace App\Models;

use App\Enums\Audit\AuditMemberRole;
use App\Enums\People\TenantRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * A DPW staff user. Tenant-scoped (tenant_id nullable only for platform
 * admins). Per-audit role is on audit_members; this model holds global
 * flags: is_platform_admin and tenant_role.
 *
 * @property string $id
 * @property string|null $tenant_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $is_platform_admin
 * @property TenantRole|null $tenant_role
 * @property int $failed_logins
 * @property Carbon|null $locked_until
 * @property string|null $mfa_app_authentication_secret
 * @property-read Tenant|null $tenant
 */
class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasUuids;
    use Notifiable;
    use SoftDeletes;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_app_authentication_secret',
        'mfa_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'tenant_role' => TenantRole::class,
            'failed_logins' => 'integer',
            'locked_until' => 'datetime',
            'mfa_recovery_codes' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<Device, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** @return HasMany<AuditMember, $this> */
    public function auditMemberships(): HasMany
    {
        return $this->hasMany(AuditMember::class);
    }

    /**
     * What this user can do on one specific audit, taking tenant-admin
     * and platform-admin into account. Returns null if the user has no
     * role on this audit (not a member, not an admin).
     */
    public function roleOnAudit(string $auditId): ?AuditMemberRole
    {
        /** @var AuditMember|null $member */
        $member = $this->auditMemberships()
            ->where('audit_id', $auditId)
            ->first();

        return $member?->role;
    }

    /**
     * Shortcut: is the user a tenant admin of their own tenant?
     */
    public function isTenantAdmin(): bool
    {
        return $this->tenant_role === TenantRole::TenantAdmin;
    }

    /**
     * Authorise access to a Filament panel.
     *
     * Phase W2 narrows the W1 shortcut: only platform admins and
     * tenant-scoped staff (tenant_role is set) can sign in to the
     * staff panel. Per-audit role is still checked by policies.
     * Viewers use a separate guard and never reach /app.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->is_platform_admin) {
            return true;
        }

        return $this->tenant_id !== null && $this->tenant_role !== null;
    }
}
