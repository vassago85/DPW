<?php

use App\Domain\Audits\CreateAuditService;
use App\Enums\Audit\AuditMemberRole;
use App\Enums\Audit\AuditSectionStatus;
use App\Enums\Audit\AuditStatus;
use App\Enums\Usage\UsageEventKind;
use App\Models\AuditMember;
use App\Models\AuditSection;
use App\Models\Client;
use App\Models\SectionTemplate;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\UsageEvent;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('audits');

test('creating an audit also creates one section per template, the lead auditor and a usage event', function () {
    $tenant = Tenant::factory()->create();
    $client = Client::query()->create(['tenant_id' => $tenant->id, 'name' => 'Afgri']);
    $site = Site::query()->create(['tenant_id' => $tenant->id, 'client_id' => $client->id, 'name' => 'Pretoria West Mill']);
    $templateA = SectionTemplate::query()->create([
        'tenant_id' => $tenant->id,
        'site_id' => $site->id,
        'code' => 'C',
        'name' => 'Milling, Mills 1 to 15',
        'unit_label_singular' => 'MILL',
        'unit_label_plural' => 'MILLS',
    ]);
    $templateB = SectionTemplate::query()->create([
        'tenant_id' => $tenant->id,
        'site_id' => $site->id,
        'code' => 'D',
        'name' => 'Storage silos',
        'unit_label_singular' => 'SILO',
        'unit_label_plural' => 'SILOS',
    ]);
    $lead = User::factory()->create(['tenant_id' => $tenant->id]);

    app(TenantContext::class)->set($tenant);

    /** @var CreateAuditService $service */
    $service = app(CreateAuditService::class);
    $audit = $service->create(
        tenantId: $tenant->id,
        clientId: $client->id,
        siteId: $site->id,
        year: 2026,
        name: '2026 structural safety audit',
        sectionTemplateIds: [$templateA->id, $templateB->id],
        leadUserId: $lead->id,
        previousAuditId: null,
        userId: $lead->id,
    );

    expect($audit->status)->toBe(AuditStatus::Planning)
        ->and($audit->year)->toBe(2026)
        ->and($audit->client_id)->toBe($client->id)
        ->and($audit->site_id)->toBe($site->id);

    expect(AuditSection::query()->where('audit_id', $audit->id)->count())->toBe(2);
    expect(
        AuditSection::query()->where('audit_id', $audit->id)->first()?->status
    )->toBe(AuditSectionStatus::Draft);

    $member = AuditMember::query()
        ->where('audit_id', $audit->id)
        ->where('user_id', $lead->id)
        ->first();
    expect($member)->not->toBeNull()
        ->and($member?->role)->toBe(AuditMemberRole::LeadAuditor)
        ->and($member?->area_ids)->toBeNull();

    $event = UsageEvent::query()
        ->where('audit_id', $audit->id)
        ->where('kind', UsageEventKind::AuditCreated->value)
        ->first();
    expect($event)->not->toBeNull();
});

test('creating an audit without a lead auditor still works but adds no members row', function () {
    $tenant = Tenant::factory()->create();
    $client = Client::query()->create(['tenant_id' => $tenant->id, 'name' => 'Afgri']);
    $site = Site::query()->create(['tenant_id' => $tenant->id, 'client_id' => $client->id, 'name' => 'Pretoria West Mill']);

    app(TenantContext::class)->set($tenant);

    $audit = app(CreateAuditService::class)->create(
        tenantId: $tenant->id,
        clientId: $client->id,
        siteId: $site->id,
        year: 2026,
        name: 'Audit without a lead yet',
        sectionTemplateIds: [],
        leadUserId: null,
        previousAuditId: null,
        userId: null,
    );

    expect(AuditMember::query()->where('audit_id', $audit->id)->count())->toBe(0);
});
