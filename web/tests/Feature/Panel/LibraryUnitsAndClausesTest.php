<?php

use App\Filament\App\Resources\Library\SectionTemplates\Pages\EditSectionTemplate;
use App\Filament\App\Resources\Library\SectionTemplates\RelationManagers\UnitsRelationManager;
use App\Filament\App\Resources\Library\Standards\Pages\EditStandard;
use App\Filament\App\Resources\Library\Standards\RelationManagers\ClausesRelationManager;
use App\Models\Client;
use App\Models\SectionTemplate;
use App\Models\Site;
use App\Models\Standard;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Livewire\Livewire;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('a tenant admin can add a unit on a section template', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $client = Client::query()->create(['tenant_id' => $admin->tenant_id, 'name' => 'Afgri']);
    $site = Site::query()->create(['tenant_id' => $admin->tenant_id, 'client_id' => $client->id, 'name' => 'Mill']);
    $template = SectionTemplate::query()->create([
        'tenant_id' => $admin->tenant_id,
        'site_id' => $site->id,
        'code' => 'C',
        'name' => 'Milling',
        'unit_label_singular' => 'MILL',
        'unit_label_plural' => 'MILLS',
    ]);

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Livewire::test(UnitsRelationManager::class, [
        'ownerRecord' => $template,
        'pageClass' => EditSectionTemplate::class,
    ])
        ->callTableAction('create', data: [
            'number' => 1,
            'label' => 'Mill 1',
        ])
        ->assertHasNoTableActionErrors();

    expect($template->units()->count())->toBe(1)
        ->and($template->units()->first()?->label)->toBe('Mill 1');
});

test('a tenant admin can add a clause on a standard', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $standard = Standard::query()->create([
        'tenant_id' => $admin->tenant_id,
        'code' => 'IMPS 007',
        'title' => 'Guarding',
    ]);

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Livewire::test(ClausesRelationManager::class, [
        'ownerRecord' => $standard,
        'pageClass' => EditStandard::class,
    ])
        ->callTableAction('create', data: [
            'ref' => '4.1.2',
            'text' => 'Guards must be in place.',
        ])
        ->assertHasNoTableActionErrors();

    expect($standard->clauses()->count())->toBe(1);
});
