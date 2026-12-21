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
