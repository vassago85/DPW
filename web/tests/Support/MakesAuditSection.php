<?php

namespace Tests\Support;

use App\Domain\Audit\AreaService;
use App\Domain\Audit\ItemService;
use App\Enums\Audit\AuditSectionStatus;
use App\Enums\Audit\AuditStatus;
use App\Models\Area;
use App\Models\Audit;
use App\Models\AuditSection;
use App\Models\Client;
use App\Models\Item;
use App\Models\Rating;
use App\Models\SectionTemplate;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

trait MakesAuditSection
{
    /**
     * @return array{
     *     tenant: Tenant,
     *     admin: User,
     *     client: Client,
     *     site: Site,
     *     template: SectionTemplate,
     *     unit: Unit,
     *     rating: Rating,
     *     audit: Audit,
     *     section: AuditSection
     * }
     */
    protected function makeAuditSection(
        int $year = 2026,
        ?Audit $previous = null,
        ?User $admin = null,
        ?SectionTemplate $template = null,
    ): array {
        $admin ??= User::factory()->tenantAdmin()->create();
        $tenant = Tenant::query()->findOrFail($admin->tenant_id);
        app(TenantContext::class)->set($tenant);

        if ($template !== null) {
            $site = Site::query()->findOrFail($template->site_id);
            $client = Client::query()->findOrFail($site->client_id);
        } else {
            $client = Client::query()->create(['tenant_id' => $tenant->id, 'name' => 'Impala']);
            $site = Site::query()->create(['tenant_id' => $tenant->id, 'client_id' => $client->id, 'name' => 'Central concentrator']);
            $template = SectionTemplate::query()->create([
                'tenant_id' => $tenant->id,
                'site_id' => $site->id,
                'code' => 'C',
                'name' => 'Milling Merensky',
                'unit_label_singular' => 'MILL',
                'unit_label_plural' => 'MILLS',
            ]);
        }

        $unit = Unit::query()->where('section_template_id', $template->id)->orderBy('number')->first()
            ?? Unit::query()->create([
                'tenant_id' => $tenant->id,
                'section_template_id' => $template->id,
                'number' => 1,
                'label' => 'Mill 1',
                'position' => 'U',
            ]);

        $rating = Rating::query()->where('tenant_id', $tenant->id)->where('code', 'A')->first()
            ?? Rating::query()->create([
                'tenant_id' => $tenant->id,
                'code' => 'A',
                'label' => 'High risk',
                'description' => 'High safety risk.',
                'colour' => '#FF7A00',
                'severity_order' => 75,
                'in_table_a' => true,
                'needs_photo' => true,
                'escalate' => true,
            ]);

        $audit = Audit::query()->create([
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'site_id' => $site->id,
            'name' => $year.' structural safety audit',
            'year' => $year,
            'status' => AuditStatus::Planning,
            'previous_audit_id' => $previous?->id,
        ]);

        $section = AuditSection::query()->create([
            'tenant_id' => $tenant->id,
            'audit_id' => $audit->id,
            'section_template_id' => $template->id,
            'lead_user_id' => $admin->id,
            'status' => AuditSectionStatus::Draft,
            'current_revision' => 0,
        ]);

        return compact('tenant', 'admin', 'client', 'site', 'template', 'unit', 'rating', 'audit', 'section');
    }

    /**
     * @return array{area: Area, sub: Area, item: Item}
     */
    protected function seedSimpleStructure(AuditSection $section): array
    {
        $areas = app(AreaService::class);
        $items = app(ItemService::class);

        $area = $areas->create(section: $section, name: 'Mill base');
        $sub = $areas->create(section: $section, name: 'Column', parentId: $area->id);
        $item = $items->create(area: $sub);

        return compact('area', 'sub', 'item');
    }
}
