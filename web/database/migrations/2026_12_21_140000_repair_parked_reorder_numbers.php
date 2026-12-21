<?php

use App\Domain\Audit\ReorderStructureService;
use App\Models\AuditSection;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Migrations\Migration;

/**
 * A drag reorder parked sibling numbers at 10000+index, then Eloquent
 * skipped writing a number that had not changed in memory. Rows left
 * on 10000 made the next drag fail the unique (parent, number) key.
 * Opening setup also repairs, but this puts live data right on deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sections = AuditSection::query()->withoutGlobalScopes()->get();

        foreach ($sections as $section) {
            $tenant = Tenant::query()->withoutGlobalScopes()->find($section->tenant_id);
            if ($tenant === null) {
                continue;
            }

            app(TenantContext::class)->set($tenant);
            app(ReorderStructureService::class)->repairParkedNumbers($section);
        }
    }

    public function down(): void
    {
        // Irreversible data repair: parked 10000 numbers were never a valid display value.
    }
};
