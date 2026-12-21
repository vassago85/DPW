<?php

use App\Filament\App\Resources\Audits\Pages\CreateAudit;
use App\Models\Audit;
use App\Models\Client;
use App\Models\SectionTemplate;
use App\Models\Site;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Livewire\Livewire;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('a tenant admin can load the audit setup list', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin)
        ->get('/app/audits')
        ->assertOk()
        ->assertSee('Audit setup');
});

test('a tenant admin can load the create-audit form', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin)
        ->get('/app/audits/create')
        ->assertOk()
        ->assertSee('Client')
        ->assertSee('Site')
        ->assertSee('Lead auditor');
});

test('creating an audit through the panel persists the audit, its sections and the lead-auditor member', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $client = Client::query()->create(['tenant_id' => $admin->tenant_id, 'name' => 'Afgri']);
    $site = Site::query()->create(['tenant_id' => $admin->tenant_id, 'client_id' => $client->id, 'name' => 'Pretoria West Mill']);
    $template = SectionTemplate::query()->create([
        'tenant_id' => $admin->tenant_id,
        'site_id' => $site->id,
        'code' => 'C',
        'name' => 'Milling',
        'unit_label_singular' => 'MILL',
        'unit_label_plural' => 'MILLS',
    ]);
    $lead = User::factory()->create(['tenant_id' => $admin->tenant_id]);

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Livewire::test(CreateAudit::class)
        ->fillForm([
            'client_id' => $client->id,
            'site_id' => $site->id,
            'year' => 2026,
            'name' => '2026 audit',
            'section_template_ids' => [$template->id],
            'lead_user_id' => $lead->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $audit = Audit::query()->where('name', '2026 audit')->first();
    expect($audit)->not->toBeNull()
        ->and($audit?->sections()->count())->toBe(1)
        ->and($audit?->members()->count())->toBe(1);
});
