<?php

use App\Domain\Audit\AreaService;
use App\Domain\Audit\ItemService;
use App\Enums\Audit\AreaOrigin;
use App\Models\AuditSection;
use App\Models\Rating;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class);

function seedAuditSection(): array
{
    $tenantId = (string) Str::uuid();
    $clientId = (string) Str::uuid();
    $siteId = (string) Str::uuid();
    $sectionTemplateId = (string) Str::uuid();
    $auditId = (string) Str::uuid();
    $sectionId = (string) Str::uuid();
    $ratingId = (string) Str::uuid();

    DB::table('tenants')->insert([
        'id' => $tenantId, 'name' => 'T', 'slug' => 'tenant-'.substr($tenantId, 0, 8),
        'settings' => '{}', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('clients')->insert([
        'id' => $clientId, 'tenant_id' => $tenantId, 'name' => 'Client',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('sites')->insert([
        'id' => $siteId, 'tenant_id' => $tenantId, 'client_id' => $clientId, 'name' => 'Site',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('section_templates')->insert([
        'id' => $sectionTemplateId, 'tenant_id' => $tenantId, 'site_id' => $siteId,
        'code' => 'C', 'name' => 'Section C',
        'unit_label_singular' => 'mill', 'unit_label_plural' => 'mills',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('audits')->insert([
        'id' => $auditId, 'tenant_id' => $tenantId, 'client_id' => $clientId, 'site_id' => $siteId,
        'name' => 'Audit', 'year' => 2026, 'status' => 'planning',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('audit_sections')->insert([
        'id' => $sectionId, 'tenant_id' => $tenantId, 'audit_id' => $auditId,
        'section_template_id' => $sectionTemplateId, 'status' => 'draft',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('ratings')->insert([
        'id' => $ratingId, 'tenant_id' => $tenantId,
        'code' => 'AAA', 'label' => 'Immediate action',
        'description' => 'Very high safety risk. Take immediate action.',
        'colour' => '#C8102E', 'severity_order' => 100,
        'in_table_a' => true, 'needs_photo' => false, 'escalate' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return [
        'tenant_id' => $tenantId,
        'section_id' => $sectionId,
        'rating_id' => $ratingId,
    ];
}

it('creates an area, creates an item under it, and rates the item — one change_event per step', function () {
    ['tenant_id' => $tenantId, 'section_id' => $sectionId, 'rating_id' => $ratingId] = seedAuditSection();

    $tenant = Tenant::query()->withoutGlobalScopes()->findOrFail($tenantId);
    app(TenantContext::class)->set($tenant);

    $section = AuditSection::query()->findOrFail($sectionId);
    $rating = Rating::query()->findOrFail($ratingId);

    $area = app(AreaService::class)->create(
        section: $section,
        name: 'Area A',
        origin: AreaOrigin::AddedWeb,
    );

    expect($area->number)->toBe(1);
    expect($area->name)->toBe('Area A');
    expect($area->origin->value)->toBe('added_web');

    $item = app(ItemService::class)->create(area: $area);

    expect($item->number)->toBe(1);
    expect($item->area_id)->toBe($area->id);
    expect($item->rating_id)->toBeNull();

    $rated = app(ItemService::class)->rate(item: $item, rating: $rating);

    expect($rated->rating_id)->toBe($ratingId);

    $events = DB::table('change_events')
        ->where('audit_section_id', $sectionId)
        ->orderBy('seq')
        ->get();

    expect($events)->toHaveCount(3);
    expect($events[0]->entity_type)->toBe('area');
    expect($events[0]->action)->toBe('create');
    expect($events[1]->entity_type)->toBe('item');
    expect($events[1]->action)->toBe('create');
    expect($events[2]->entity_type)->toBe('item');
    expect($events[2]->action)->toBe('update');
    expect($events[2]->field)->toBe('rating_id');
    expect($events[1]->prev_hash)->toBe($events[0]->hash);
    expect($events[2]->prev_hash)->toBe($events[1]->hash);
});

it('setUnits writes a change event with the old and new unit ids', function () {
    ['section_id' => $sectionId] = seedAuditSection();
    $tenant = Tenant::query()->withoutGlobalScopes()->first();
    app(TenantContext::class)->set($tenant);

    $section = AuditSection::query()->findOrFail($sectionId);
    $area = app(AreaService::class)->create(section: $section, name: 'Area A');
    $item = app(ItemService::class)->create(area: $area);
    $unitId = (string) Str::uuid();

    $updated = app(ItemService::class)->setUnits($item, [$unitId]);

    expect($updated->unit_ids)->toBe([$unitId]);

    $event = DB::table('change_events')
        ->where('audit_section_id', $sectionId)
        ->where('field', 'unit_ids')
        ->first();

    expect($event)->not->toBeNull()
        ->and($event->entity_type)->toBe('item');
});

it('refuses a sub-area under a sub-area at the DB trigger', function () {
    ['section_id' => $sectionId] = seedAuditSection();
    $tenant = Tenant::query()->withoutGlobalScopes()->first();
    app(TenantContext::class)->set($tenant);

    $section = AuditSection::query()->findOrFail($sectionId);

    $root = app(AreaService::class)->create(section: $section, name: 'Root');
    $sub = app(AreaService::class)->create(section: $section, name: 'Sub', parentId: $root->id);

    expect(fn () => app(AreaService::class)->create(section: $section, name: 'Nested', parentId: $sub->id))
        ->toThrow(QueryException::class, 'sub-area under a sub-area');
});
