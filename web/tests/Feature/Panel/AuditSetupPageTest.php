<?php

use App\Domain\Audit\AreaService;
use App\Domain\Audit\ItemService;
use App\Filament\App\Resources\Audits\Pages\SetupAuditSection;
use App\Models\Area;
use App\Models\Item;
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
        ->assertDontSee('Column')
        ->assertSee('Team for this audit');
});

test('clicking an area expands its sub areas and items', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->assertDontSee('Column')
        ->call('toggleArea', $seeded['area']->id)
        ->assertSee('Column')
        ->call('toggleArea', $seeded['sub']->id)
        ->assertSee('01');
});

test('adding a sub area keeps the form under that area, not at the bottom of the tree', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);

    $this->actingAs($fx['admin']);

    $page = Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('startSubArea', $seeded['area']->id)
        ->assertSee('Sub area name')
        ->assertSee('Add sub area');

    $html = $page->html();
    $formAt = strpos($html, 'Sub area name');
    $importAt = strpos($html, 'Import spreadsheet');
    expect($formAt)->not->toBeFalse()
        ->and($importAt)->not->toBeFalse()
        ->and($formAt)->toBeLessThan($importAt);

    $page->set('newSubAreaName', 'Transfer chute')
        ->call('addSubArea')
        ->assertSee('Transfer chute');

    $sub = Area::query()
        ->where('audit_section_id', $fx['section']->id)
        ->where('name', 'Transfer chute')
        ->first();

    expect($sub)->not->toBeNull()
        ->and($sub?->parent_id)->toBe($seeded['area']->id);
});

test('items are added under a sub area, not directly on the area', function () {
    $fx = $this->makeAuditSection();
    $area = app(AreaService::class)->create(section: $fx['section'], name: 'Process plant');

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('toggleArea', $area->id)
        ->assertSee('Add a sub area, then add items under it.')
        ->call('addItem', $area->id);

    expect(Item::query()->where('area_id', $area->id)->count())->toBe(0);

    $sub = app(AreaService::class)->create(section: $fx['section'], name: 'Conveyor', parentId: $area->id);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('addItem', $sub->id)
        ->assertHasNoErrors();

    expect(Item::query()->where('area_id', $sub->id)->count())->toBe(1);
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
        ->call('toggleArea', $seeded['area']->id)
        ->call('toggleArea', $seeded['sub']->id)
        ->assertSee('01')
        ->assertSee('Mill 1');
});

test('areas that share a position stay in number order', function () {
    $fx = $this->makeAuditSection();
    $areas = app(AreaService::class);
    $first = $areas->create(section: $fx['section'], name: 'Boiler house');
    $second = $areas->create(section: $fx['section'], name: 'Process plant');
    Area::query()->whereKey([$first->id, $second->id])->update(['position' => 'k']);

    $this->actingAs($fx['admin']);

    $html = Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])->html();

    expect(strpos($html, 'Boiler house'))->toBeLessThan(strpos($html, 'Process plant'));
});

test('renaming an area while typing writes the new name', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('renameArea', $seeded['area']->id, 'Mill house north')
        ->assertHasNoErrors()
        ->assertSee('Mill house north');

    expect(Area::query()->find($seeded['area']->id)?->name)->toBe('Mill house north');
});

test('renaming an item while typing writes the new name', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('renameItem', $seeded['item']->id, 'North column base')
        ->assertHasNoErrors();

    expect(Item::query()->find($seeded['item']->id)?->name)->toBe('North column base');
});

test('removing an item hides it and renumbers the rest', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);
    $second = app(ItemService::class)->create(area: $seeded['sub']);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('removeItem', $seeded['item']->id)
        ->assertHasNoErrors();

    expect(Item::query()->find($seeded['item']->id))->toBeNull()
        ->and(Item::query()->find($second->id)?->number)->toBe(1);
});

test('removing a sub area hides it, removes its items and renumbers the rest', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);
    $second = app(AreaService::class)->create(section: $fx['section'], name: 'Drive end', parentId: $seeded['area']->id);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('removeArea', $seeded['sub']->id)
        ->assertHasNoErrors();

    expect(Area::query()->find($seeded['sub']->id))->toBeNull()
        ->and(Item::query()->find($seeded['item']->id))->toBeNull()
        ->and(Area::query()->find($second->id)?->number)->toBe(1);
});

test('removing an area hides it and its sub areas', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);
    $other = app(AreaService::class)->create(section: $fx['section'], name: 'Process plant');

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('removeArea', $seeded['area']->id)
        ->assertHasNoErrors();

    expect(Area::query()->find($seeded['area']->id))->toBeNull()
        ->and(Area::query()->find($seeded['sub']->id))->toBeNull()
        ->and(Item::query()->find($seeded['item']->id))->toBeNull()
        ->and(Area::query()->find($other->id)?->number)->toBe(1);
});

test('picking a mill on an item labels it with that unit', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('toggleArea', $seeded['area']->id)
        ->call('toggleArea', $seeded['sub']->id)
        ->call('toggleItemUnit', $seeded['item']->id, $fx['unit']->id)
        ->assertSee('Mill 1');

    expect(Item::query()->find($seeded['item']->id)?->unit_ids)->toBe([$fx['unit']->id]);
});

test('reordering items from the setup page never leaves a 10000 number', function () {
    $fx = $this->makeAuditSection();
    $area = app(AreaService::class)->create(section: $fx['section'], name: 'Process plant');
    $items = app(ItemService::class);
    $a = $items->create(area: $area);
    $b = $items->create(area: $area);
    $c = $items->create(area: $area);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])
        ->call('toggleArea', $area->id)
        ->call('reorderItems', $area->id, [$a->id, $c->id, $b->id])
        ->call('reorderItems', $area->id, [$c->id, $a->id, $b->id])
        ->assertHasNoErrors()
        ->assertDontSee('10000');

    expect(Item::query()->find($c->id)?->number)->toBe(1)
        ->and(Item::query()->find($a->id)?->number)->toBe(2)
        ->and(Item::query()->find($b->id)?->number)->toBe(3);
});

test('opening setup repairs parked 10000 item numbers', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);
    $second = app(ItemService::class)->create(area: $seeded['sub']);

    Item::query()->whereKey($seeded['item']->id)->update(['number' => 10000]);
    Item::query()->whereKey($second->id)->update(['number' => 10001]);

    $this->actingAs($fx['admin']);

    Livewire::test(SetupAuditSection::class, [
        'record' => $fx['audit']->id,
        'section' => $fx['section']->id,
    ])->assertDontSee('10000');

    expect(Item::query()->find($seeded['item']->id)?->number)->toBe(1)
        ->and(Item::query()->find($second->id)?->number)->toBe(2);
});

test('staff who are not on the audit cannot open setup', function () {
    $fx = $this->makeAuditSection();
    $outsider = User::factory()->create(['tenant_id' => $fx['tenant']->id]);

    $this->actingAs($outsider)
        ->get('/app/audits/'.$fx['audit']->id.'/setup/'.$fx['section']->id)
        ->assertForbidden();
});
