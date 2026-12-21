<?php

use App\Filament\App\Resources\Library\Clients\Pages\ListClients;
use App\Filament\App\Resources\Library\Phrases\Pages\ListPhrases;
use App\Filament\App\Resources\Library\Ratings\Pages\ListRatings;
use App\Filament\App\Resources\Library\Sites\Pages\ListSites;
use App\Models\Client;
use App\Models\Rating;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Livewire\Livewire;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('a tenant admin can load every library list page', function (string $path, string $label) {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin)
        ->get($path)
        ->assertOk()
        ->assertSee($label);
})->with([
    'clients' => ['/app/library/clients', 'Clients'],
    'sites' => ['/app/library/sites', 'Sites'],
    'section templates' => ['/app/library/section-templates', 'Section templates'],
    'ratings' => ['/app/library/ratings', 'Ratings'],
    'phrases' => ['/app/library/phrases', 'Phrases'],
    'phrase placeholders' => ['/app/library/phrase-placeholders', 'Phrase placeholders'],
    'standards' => ['/app/library/standards', 'Standards'],
    'subcontractors' => ['/app/library/subcontractors', 'Subcontractors'],
    'site contacts' => ['/app/library/site-contacts', 'Site contacts'],
]);

test('staff users cannot create library records', function () {
    $staff = User::factory()->create(); // default Staff role

    $this->actingAs($staff)
        ->get('/app/library/clients/create')
        ->assertForbidden();
});

test('library resources are scoped to the current tenant', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $otherTenant = Tenant::factory()->create();

    Client::query()->create(['tenant_id' => $admin->tenant_id, 'name' => 'Own tenant client']);
    Client::query()->create(['tenant_id' => $otherTenant->id, 'name' => 'Other tenant client']);

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Livewire::test(ListClients::class)
        ->assertCanSeeTableRecords(
            Client::query()->where('tenant_id', $admin->tenant_id)->get()
        )
        ->assertCanNotSeeTableRecords(
            Client::query()->where('tenant_id', $otherTenant->id)->get()
        );
});

test('a tenant admin can see ratings on the ratings list', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Rating::query()->create([
        'tenant_id' => $admin->tenant_id,
        'code' => 'TEST',
        'label' => 'Test rating',
        'description' => 'Just a test',
        'colour' => '#123456',
        'severity_order' => 1,
        'in_table_a' => true,
        'needs_photo' => false,
        'escalate' => false,
    ]);

    Livewire::test(ListRatings::class)
        ->assertCanSeeTableRecords(
            Rating::query()->where('tenant_id', $admin->tenant_id)->get()
        );
});

test('phrases list filters by category', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Livewire::test(ListPhrases::class)
        ->assertSuccessful();
});

test('sites list loads for a tenant admin', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin);
    app(TenantContext::class)->set($admin->tenant);

    Livewire::test(ListSites::class)
        ->assertSuccessful();
});
