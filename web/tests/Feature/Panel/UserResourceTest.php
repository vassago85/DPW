<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('a tenant admin sees the users list', function () {
    $admin = User::factory()->tenantAdmin()->create();

    $this->actingAs($admin)
        ->get('/app/users')
        ->assertOk()
        ->assertSee('Users');
});

test('staff cannot see the users list', function () {
    $staff = User::factory()->create(); // default tenant_role = Staff

    $this->actingAs($staff)
        ->get('/app/users')
        ->assertForbidden();
});

test('a tenant admin only sees users in their own tenant', function () {
    $admin = User::factory()->tenantAdmin()->create(['name' => 'Priya Admin']);
    User::factory()->create(['tenant_id' => $admin->tenant_id, 'name' => 'Zola Staff']);
    User::factory()->create(['name' => 'Someone Else']); // another tenant

    $this->actingAs($admin);

    $table = \Livewire\Livewire::test(\App\Filament\App\Resources\Users\Pages\ListUsers::class)
        ->assertCanSeeTableRecords(
            User::query()->where('tenant_id', $admin->tenant_id)->get()
        )
        ->assertCanNotSeeTableRecords(
            User::query()->where('tenant_id', '!=', $admin->tenant_id)->get()
        );

    expect(true)->toBeTrue();
});

test('the unlock action clears a locked account', function () {
    $admin = User::factory()->tenantAdmin()->create();
    $locked = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'failed_logins' => 0,
        'locked_until' => Carbon::now()->addMinutes(10),
    ]);

    $this->actingAs($admin);

    \Livewire\Livewire::test(\App\Filament\App\Resources\Users\Pages\ListUsers::class)
        ->callTableAction('unlock', $locked);

    $locked->refresh();
    expect($locked->locked_until)->toBeNull()
        ->and($locked->failed_logins)->toBe(0);
});
