<?php

use App\Models\Device;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('a tenant admin sees the devices list', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin)
        ->get('/app/devices')
        ->assertOk()
        ->assertSee('Devices');
});

test('staff cannot see the devices list', function () {
    $staff = User::factory()->create();

    $this->actingAs($staff)
        ->get('/app/devices')
        ->assertForbidden();
});

test('revoke action marks the device revoked and deletes its sanctum token', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $deviceUuid = (string) Str::uuid();

    $device = Device::query()->create([
        'id' => (string) Str::uuid(),
        'tenant_id' => $admin->tenant_id,
        'user_id' => $admin->id,
        'device_uuid' => $deviceUuid,
        'model' => 'Pixel 8a',
        'os_version' => '15',
        'app_version' => '0.1.0',
    ]);

    $admin->createToken($deviceUuid);
    expect($admin->tokens()->count())->toBe(1);

    $this->actingAs($admin);

    \Livewire\Livewire::test(\App\Filament\App\Resources\Devices\Pages\ListDevices::class)
        ->callTableAction('revoke', $device);

    $device->refresh();
    expect($device->revoked_at)->not->toBeNull()
        ->and($device->wipe_confirmed_at)->toBeNull()
        ->and($admin->tokens()->count())->toBe(0);
});

test('revoke and wipe flags wipe_confirmed_at and clears tokens', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $deviceUuid = (string) Str::uuid();

    $device = Device::query()->create([
        'id' => (string) Str::uuid(),
        'tenant_id' => $admin->tenant_id,
        'user_id' => $admin->id,
        'device_uuid' => $deviceUuid,
        'model' => 'Pixel 8a',
    ]);

    $admin->createToken($deviceUuid);

    $this->actingAs($admin);

    \Livewire\Livewire::test(\App\Filament\App\Resources\Devices\Pages\ListDevices::class)
        ->callTableAction('revoke_and_wipe', $device);

    $device->refresh();
    expect($device->revoked_at)->not->toBeNull()
        ->and($device->wipe_confirmed_at)->not->toBeNull()
        ->and($admin->tokens()->count())->toBe(0);
});

test('a tenant admin only sees devices from their own tenant', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $otherTenant = Tenant::factory()->create();
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    Device::query()->create([
        'id' => (string) Str::uuid(),
        'tenant_id' => $admin->tenant_id,
        'user_id' => $admin->id,
        'device_uuid' => (string) Str::uuid(),
        'model' => 'Mine',
    ]);
    Device::query()->create([
        'id' => (string) Str::uuid(),
        'tenant_id' => $otherTenant->id,
        'user_id' => $otherUser->id,
        'device_uuid' => (string) Str::uuid(),
        'model' => 'Theirs',
    ]);

    // Livewire::test() skips the HTTP middleware, so set the tenant
    // context explicitly — that is what SetTenantContextFromUser does on
    // a real request.
    $this->actingAs($admin);
    app(\App\Support\Tenancy\TenantContext::class)->set($admin->tenant);

    \Livewire\Livewire::test(\App\Filament\App\Resources\Devices\Pages\ListDevices::class)
        ->assertCanSeeTableRecords(
            Device::query()->withoutGlobalScopes()->where('tenant_id', $admin->tenant_id)->get()
        )
        ->assertCanNotSeeTableRecords(
            Device::query()->withoutGlobalScopes()->where('tenant_id', $otherTenant->id)->get()
        );
});
