<?php

use App\Domain\History\ChainVerifier;
use App\Domain\History\ChangeLogger;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class);

function makeSection(): array
{
    $tenantId = (string) Str::uuid();
    $clientId = (string) Str::uuid();
    $siteId = (string) Str::uuid();
    $sectionTemplateId = (string) Str::uuid();
    $auditId = (string) Str::uuid();
    $sectionId = (string) Str::uuid();

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'name' => 'T',
        'slug' => 'tenant-'.substr($tenantId, 0, 8),
        'settings' => '{}',
        'created_at' => now(),
        'updated_at' => now(),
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

    return [
        'tenant_id' => $tenantId,
        'section_id' => $sectionId,
    ];
}

it('chains two events with monotonically increasing seq and matching hashes', function () {
    [$tenantId, $sectionId] = array_values(makeSection());

    $tenant = Tenant::query()->withoutGlobalScopes()->findOrFail($tenantId);
    app(TenantContext::class)->set($tenant);

    $logger = app(ChangeLogger::class);

    DB::transaction(function () use ($logger, $sectionId) {
        $logger->record(
            auditSectionId: $sectionId,
            action: ChangeEventAction::Create,
            entityType: 'item',
            entityId: '11111111-1111-1111-1111-111111111111',
            newValue: ['status' => 'draft'],
            source: ChangeEventSource::Web,
        );
    });

    DB::transaction(function () use ($logger, $sectionId) {
        $logger->record(
            auditSectionId: $sectionId,
            action: ChangeEventAction::Update,
            entityType: 'item',
            entityId: '11111111-1111-1111-1111-111111111111',
            oldValue: ['rating' => null],
            newValue: ['rating' => 'AAA'],
            field: 'rating',
            source: ChangeEventSource::Web,
        );
    });

    $rows = DB::table('change_events')
        ->where('audit_section_id', $sectionId)
        ->orderBy('seq')
        ->get();

    expect($rows)->toHaveCount(2);
    expect((int) $rows[1]->seq)->toBeGreaterThan((int) $rows[0]->seq);
    expect($rows[0]->prev_hash)->toBeNull();
    expect($rows[1]->prev_hash)->toBe($rows[0]->hash);

    $issues = app(ChainVerifier::class)->verifySection($sectionId);
    expect($issues)->toBe([]);
});
