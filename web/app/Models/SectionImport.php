<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Excel import of a previous report into an audit section (W4d).
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $audit_section_id
 * @property string $status
 * @property string $spreadsheet_path
 * @property string|null $photos_zip_path
 * @property int $imported_count
 * @property int $rejected_count
 * @property array<int, array{row: int, reason: string}> $rejected_rows
 * @property string|null $error
 * @property string|null $requested_by
 */
class SectionImport extends TenantModel
{
    protected function casts(): array
    {
        return [
            'imported_count' => 'integer',
            'rejected_count' => 'integer',
            'rejected_rows' => 'array',
        ];
    }

    public function auditSection(): BelongsTo
    {
        return $this->belongsTo(AuditSection::class);
    }
}
