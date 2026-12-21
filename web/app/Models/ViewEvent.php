<?php

namespace App\Models;

use App\Enums\Access\ViewEventAction;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One viewer action: sign_in, view_report, download_report. Log-only
 * (no soft deletes, no updates), used for the admin access audit view.
 */
class ViewEvent extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $guarded = [];

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'action' => ViewEventAction::class,
            'meta' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class);
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }

    public function reportVersion(): BelongsTo
    {
        return $this->belongsTo(ReportVersion::class);
    }
}
