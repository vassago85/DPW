<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Area;
use App\Models\AuditSection;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Drag to reorder on the setup tree. Positions follow the new order
 * and numbers update for that parent only (W4 acceptance).
 */
final class ReorderStructureService
{
    public function __construct(private readonly ChangeLogger $changes) {}

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorderAreas(
        AuditSection $section,
        ?string $parentId,
        array $orderedIds,
        ?string $userId = null,
    ): void {
        DB::transaction(function () use ($section, $parentId, $orderedIds, $userId) {
            $query = Area::query()
                ->where('audit_section_id', $section->id);
            if ($parentId === null) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }

            $siblings = $query->get()->keyBy('id');
            if ($siblings->count() !== count($orderedIds) || $siblings->keys()->diff($orderedIds)->isNotEmpty()) {
                throw new RuntimeException('Reorder list does not match the areas in this parent.');
            }

            $offset = 10000;
            foreach ($orderedIds as $index => $id) {
                Area::query()->whereKey($id)->update(['number' => $offset + $index]);
            }

            $previous = null;
            foreach ($orderedIds as $index => $id) {
                /** @var Area $area */
                $area = $siblings[$id];
                $oldNumber = $area->number;
                $oldPosition = $area->position;
                $position = FractionalIndex::between($previous, null);
                $number = $index + 1;

                $area->number = $number;
                $area->position = $position;
                $area->save();

                $this->changes->record(
                    auditSectionId: $section->id,
                    action: ChangeEventAction::Update,
                    entityType: 'area',
                    entityId: $area->id,
                    oldValue: ['number' => $oldNumber, 'position' => $oldPosition],
                    newValue: ['number' => $number, 'position' => $position],
                    field: 'position',
                    source: ChangeEventSource::Web,
                    userId: $userId,
                );

                $previous = $position;
            }
        });
    }

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorderItems(Area $area, array $orderedIds, ?string $userId = null): void
    {
        DB::transaction(function () use ($area, $orderedIds, $userId) {
            $siblings = Item::query()->where('area_id', $area->id)->get()->keyBy('id');
            if ($siblings->count() !== count($orderedIds) || $siblings->keys()->diff($orderedIds)->isNotEmpty()) {
                throw new RuntimeException('Reorder list does not match the items in this area.');
            }

            $offset = 10000;
            foreach ($orderedIds as $index => $id) {
                Item::query()->whereKey($id)->update(['number' => $offset + $index]);
            }

            $previous = null;
            foreach ($orderedIds as $index => $id) {
                /** @var Item $item */
                $item = $siblings[$id];
                $oldNumber = $item->number;
                $oldPosition = $item->position;
                $position = FractionalIndex::between($previous, null);
                $number = $index + 1;

                $item->number = $number;
                $item->position = $position;
                $item->save();

                $this->changes->record(
                    auditSectionId: $area->audit_section_id,
                    action: ChangeEventAction::Update,
                    entityType: 'item',
                    entityId: $item->id,
                    oldValue: ['number' => $oldNumber, 'position' => $oldPosition],
                    newValue: ['number' => $number, 'position' => $position],
                    field: 'position',
                    source: ChangeEventSource::Web,
                    userId: $userId,
                );

                $previous = $position;
            }
        });
    }
}
