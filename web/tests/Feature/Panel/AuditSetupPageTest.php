<?php

use App\Filament\App\Resources\Audits\Pages\SetupAuditSection;
use App\Models\Area;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\RefreshDpwDatabase;
use Tests\Support\MakesAuditSection;

uses(RefreshDpwDatabase::class, MakesAuditSection::class)->group('panel');

test('a tenant admin can open the section setup page and see the structure', function () {
    $fx = $this->makeAuditSection();
    $this->seedSimpleStructure($fx['section']);

    $this->actingAs($fx['admin'])
        ->get('/app/audits/'.$fx['audit']->id.'/setup/'.$fx['section']->id)
        ->assertOk()
        ->assertSee('Set up Section C, Milling Merensky')
        ->assertSee('Mill base')
        ->assertSee('Column')
        ->assertSee('Team for this audit');
});

test('adding an area from the setup page writes it on the section', function () {
    $fx = $this->makeAuditSection();

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('addArea', 'Conveyor transfer')
        ->assertHasNoErrors();

    expect(Area::query()->where('audit_section_id', $fx['section']->id)->where('name', 'Conveyor transfer')->exists())->toBeTrue();
});

test('the setup tree labels an item with its unit numbers', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);
    $seeded['item']->unit_ids = [$fx['unit']->id];
    $seeded['item']->save();

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('toggleArea', $seeded['sub']->id)
        ->assertSee('01. Mill 1');
});

test('staff who are not on the audit cannot open setup', function () {
    $fx = $this->makeAuditSection();
    $outsider = User::factory()->create(['tenant_id' => $fx['tenant']->id]);

    $this->actingAs($outsider)
        ->get('/app/audits/'.$fx['audit']->id.'/setup/'.$fx['section']->id)
        ->assertForbidden();
});
