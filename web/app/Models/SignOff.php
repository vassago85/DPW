<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * On-site sign off on an inspection. Signature image stored on
 * MinIO; drawn on the phone (inspector) or scanned in later.
 */
class SignOff extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function signedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by_user_id');
    }

    public function signedBySiteContact(): BelongsTo
    {
        return $this->belongsTo(SiteContact::class, 'signed_by_site_contact_id');
    }
}
