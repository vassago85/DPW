<?php

use App\Models\User;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('the DPW staff panel renders its login page', function () {
    $response = $this->get('/app/login');

    $response->assertOk();
    $response->assertSee('DPW');
});

test('an unauthenticated visit to /app redirects to the panel login', function () {
    $this->get('/app')->assertRedirect('/app/login');
});

test('each navigation item in the staff panel loads for an authenticated user', function (string $path, string $label) {
    $user = User::factory()->tenantAdmin()->create();

    $this->actingAs($user)
        ->get($path)
        ->assertOk()
        ->assertSee($label);
})->with([
    'dashboard' => ['/app', 'Dashboard'],
    'audit setup' => ['/app/audits', 'Audit setup'],
    'profile' => ['/app/profile', 'Profile'],
    'review queue' => ['/app/review-queue', 'Review queue'],
    'publish' => ['/app/publish', 'Publish'],
    'report preview' => ['/app/report-preview', 'Report preview'],
    'close-out' => ['/app/closeout', 'Close-out'],
    'clients' => ['/app/library/clients', 'Clients'],
    'sites' => ['/app/library/sites', 'Sites'],
    'section templates' => ['/app/library/section-templates', 'Section templates'],
    'ratings' => ['/app/library/ratings', 'Ratings'],
    'phrases' => ['/app/library/phrases', 'Phrases'],
    'phrase placeholders' => ['/app/library/phrase-placeholders', 'Phrase placeholders'],
    'standards' => ['/app/library/standards', 'Standards'],
    'subcontractors' => ['/app/library/subcontractors', 'Subcontractors'],
    'site contacts' => ['/app/library/site-contacts', 'Site contacts'],
    'users' => ['/app/users', 'Users'],
    'devices' => ['/app/devices', 'Devices'],
]);

test('a tenant admin cannot open the tenants list', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin)
        ->get('/app/tenants')
        ->assertForbidden();
});

test('a platform admin can open the tenants list', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->get('/app/tenants')
        ->assertOk()
        ->assertSee('Tenants');
});
