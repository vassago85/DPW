<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An Android device signed in for one user. Carries the device-shaped
 * sync watermark and the admin controls (revoke, wipe confirmation).
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $user_id
 * @property string $device_uuid
 * @property string|null $model
 * @property string|null $os_version
 * @property string|null $app_version
 * @property string|null $push_token
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $wipe_confirmed_at
 * @property string|null $revoked_by
 * @property-read User|null $user
 */
class Device extends TenantModel
{
    use HasFactory;

    protected $hidden = [
        'push_token',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
            'wipe_confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
