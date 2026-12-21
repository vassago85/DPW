<?php

use App\Domain\Audit\AreaService;
use App\Domain\Audit\ItemService;
use App\Domain\Audit\ReorderStructureService;
use App\Models\Area;
use App\Models\Item;
use Tests\Concerns\RefreshDpwDatabase;
use Tests\Support\MakesAuditSection;

uses(RefreshDpwDatabase::class, MakesAuditSection::class)->group('audits');

test('reordering areas updates their numbers and leaves other parents alone', function () {
    $fx = $this->makeAuditSection();
    $areas = app(AreaService::class);

    $first = $areas->create(section: $fx['section'], name: 'Mill base');
    $second = $areas->create(section: $fx['section'], name: 'Console walkway');
    $third = $areas->create(section: $fx['section'], name: 'Level 01');
    $sub = $areas->create(section: $fx['section'], name: 'Column', parentId: $first->id);
    $item = app(ItemService::class)->create(area: $sub);

    app(ReorderStructureService::class)->reorderAreas(
        section: $fx['section'],
        parentId: null,
        orderedIds: [$third->id, $first->id, $second->id],
        userId: $fx['admin']->id,
    );

    expect(Area::query()->find($third->id)?->number)->toBe(1)
        ->and(Area::query()->find($first->id)?->number)->toBe(2)
        ->and(Area::query()->find($second->id)?->number)->toBe(3)
        ->and(Area::query()->find($sub->id)?->number)->toBe(1)
        ->and(Item::query()->find($item->id)?->number)->toBe(1);

    $positions = Area::query()
        ->where('audit_section_id', $fx['section']->id)
        ->whereNull('parent_id')
        ->get()
        ->sortBy(fn (Area $area) => $area->position, SORT_STRING)
        ->pluck('id')
        ->values()
        ->all();

    expect($positions)->toBe([$third->id, $first->id, $second->id]);
});

test('reordering items updates item numbers inside that parent only', function () {
    $fx = $this->makeAuditSection();
    $areas = app(AreaService::class);
    $items = app(ItemService::class);

    $area = $areas->create(section: $fx['section'], name: 'Mill base');
    $other = $areas->create(section: $fx['section'], name: 'Walkway');
    $a = $items->create(area: $area);
    $b = $items->create(area: $area);
    $c = $items->create(area: $area);
    $untouched = $items->create(area: $other);

    app(ReorderStructureService::class)->reorderItems(
        area: $area,
        orderedIds: [$c->id, $a->id, $b->id],
        userId: $fx['admin']->id,
    );

    expect(Item::query()->find($c->id)?->number)->toBe(1)
        ->and(Item::query()->find($a->id)?->number)->toBe(2)
        ->and(Item::query()->find($b->id)?->number)->toBe(3)
        ->and(Item::query()->find($untouched->id)?->number)->toBe(1);
});

test('reordering items keeps a sibling number that does not change and never leaves 10000', function () {
    $fx = $this->makeAuditSection();
    $area = app(AreaService::class)->create(section: $fx['section'], name: 'Process plant');
    $items = app(ItemService::class);
    $a = $items->create(area: $area);
    $b = $items->create(area: $area);
    $c = $items->create(area: $area);
    $d = $items->create(area: $area);

    app(ReorderStructureService::class)->reorderItems(
        area: $area,
        orderedIds: [$a->id, $c->id, $b->id, $d->id],
        userId: $fx['admin']->id,
    );

    $numbers = Item::query()->where('area_id', $area->id)->pluck('number', 'id');

    expect($numbers[$a->id])->toBe(1)
        ->and($numbers[$c->id])->toBe(2)
        ->and($numbers[$b->id])->toBe(3)
        ->and($numbers[$d->id])->toBe(4)
        ->and($numbers->max())->toBeLessThan(ReorderStructureService::PARK_OFFSET);

    app(ReorderStructureService::class)->reorderItems(
        area: $area,
        orderedIds: [$d->id, $a->id, $c->id, $b->id],
        userId: $fx['admin']->id,
    );

    $again = Item::query()->where('area_id', $area->id)->orderBy('number')->pluck('id')->all();

    expect($again)->toBe([$d->id, $a->id, $c->id, $b->id])
        ->and(Item::query()->where('area_id', $area->id)->max('number'))->toBe(4);
});

test('reordering areas keeps a sibling number that does not change and never leaves 10000', function () {
    $fx = $this->makeAuditSection();
    $areas = app(AreaService::class);
    $first = $areas->create(section: $fx['section'], name: 'Boiler house');
    $second = $areas->create(section: $fx['section'], name: 'Raw material store');
    $third = $areas->create(section: $fx['section'], name: 'Mill house');

    app(ReorderStructureService::class)->reorderAreas(
        section: $fx['section'],
        parentId: null,
        orderedIds: [$first->id, $third->id, $second->id],
        userId: $fx['admin']->id,
    );

    expect(Area::query()->find($first->id)?->number)->toBe(1)
        ->and(Area::query()->find($third->id)?->number)->toBe(2)
        ->and(Area::query()->find($second->id)?->number)->toBe(3)
        ->and(Area::query()->where('audit_section_id', $fx['section']->id)->max('number'))->toBeLessThan(ReorderStructureService::PARK_OFFSET);
});

test('repair puts parked 10000 numbers back in position order', function () {
    $fx = $this->makeAuditSection();
    $area = app(AreaService::class)->create(section: $fx['section'], name: 'Process plant');
    $items = app(ItemService::class);
    $a = $items->create(area: $area);
    $b = $items->create(area: $area);
    $c = $items->create(area: $area);

    Item::query()->whereKey($a->id)->update(['number' => 10000]);
    Item::query()->whereKey($c->id)->update(['number' => 10002]);

    app(ReorderStructureService::class)->repairParkedNumbers($fx['section'], $fx['admin']->id);

    expect(Item::query()->find($a->id)?->number)->toBe(1)
        ->and(Item::query()->find($b->id)?->number)->toBe(2)
        ->and(Item::query()->find($c->id)?->number)->toBe(3);
});
