<?php

use App\Enums\Library\PhraseCategory;
use App\Models\Phrase;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('panel');

test('seeded demo phrases use valid categories and the phrases list loads', function () {
    $this->seed(DemoSeeder::class);

    $admin = User::query()->where('email', 'admin@blueconsult.test')->first();
    expect($admin)->not->toBeNull();

    $categories = Phrase::query()->pluck('category')->unique()->map(
        fn (PhraseCategory $category) => $category->value
    )->sort()->values()->all();

    expect($categories)->toBe(['action', 'defect', 'recommendation', 'risk', 'standard']);

    $this->actingAs($admin)
        ->get('/app/library/phrases')
        ->assertOk()
        ->assertSee('Phrases')
        ->assertSee('Surface corrosion observed');
});

test('every library list loads against the seeded demo tenant', function (string $path, string $label) {
    $this->seed(DemoSeeder::class);

    $admin = User::query()->where('email', 'admin@blueconsult.test')->first();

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
    'audits' => ['/app/audits', 'Audit setup'],
    'users' => ['/app/users', 'Users'],
    'devices' => ['/app/devices', 'Devices'],
]);
