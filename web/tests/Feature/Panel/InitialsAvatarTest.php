<?php

use App\Filament\App\Avatar\InitialsAvatarProvider;
use App\Models\User;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('the staff panel avatar is a local initials image', function () {
    $admin = User::factory()->tenantAdmin()->create(['name' => 'Daniel Barnard']);

    $html = $this->actingAs($admin)
        ->get('/app')
        ->assertOk()
        ->assertDontSee('ui-avatars.com')
        ->getContent();

    expect($html)->toContain('data:image/svg+xml')
        ->and($html)->toContain(rawurlencode('DB'));
});

test('the initials avatar provider never calls a third-party host', function () {
    $user = User::factory()->create(['name' => 'Daniel Barnard']);

    $url = app(InitialsAvatarProvider::class)->get($user);

    expect($url)->toStartWith('data:image/svg+xml')
        ->and($url)->not->toContain('ui-avatars.com')
        ->and(rawurldecode($url))->toContain('>DB</text>');
});
