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
    'audit setup' => ['/app/audit-setup', 'Audit setup'],
    'review queue' => ['/app/review-queue', 'Review queue'],
    'publish' => ['/app/publish', 'Publish'],
    'report preview' => ['/app/report-preview', 'Report preview'],
    'close-out' => ['/app/closeout', 'Close-out'],
    'library' => ['/app/library', 'Library'],
    'users' => ['/app/users', 'Users'],
    'devices' => ['/app/devices', 'Devices'],
]);
