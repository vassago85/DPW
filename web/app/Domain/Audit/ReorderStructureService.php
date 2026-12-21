<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Area;
use App\Models\AuditSection;
use App\Models\Item;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Drag to reorder on the setup tree. Positions follow the new order
 * and numbers update for that parent only (W4 acceptance).
 *
 * Numbers are parked at 10000+index first so the unique
 * (parent, number) constraint cannot collide mid-write. The in-memory
 * models must be refreshed after that park, otherwise Eloquent treats
 * an unchanged number as clean and leaves 10000 on the row.
 */
final class ReorderStructureService
{
    public const PARK_OFFSET = 10000;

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
            $siblings = $this->areaSiblings($section->id, $parentId);
            if ($siblings->count() !== count($orderedIds) || $siblings->keys()->diff($orderedIds)->isNotEmpty()) {
                throw new RuntimeException('Reorder list does not match the areas in this parent.');
            }

            $this->parkNumbers(Area::class, $orderedIds);

            $previous = null;
            foreach ($orderedIds as $index => $id) {
                /** @var Area $area */
                $area = Area::query()->whereKey($id)->firstOrFail();
                $oldNumber = $siblings[$id]->number;
                $oldPosition = $siblings[$id]->position;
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

            $this->parkNumbers(Item::class, $orderedIds);

            $previous = null;
            foreach ($orderedIds as $index => $id) {
                /** @var Item $item */
                $item = Item::query()->whereKey($id)->firstOrFail();
                $oldNumber = $siblings[$id]->number;
                $oldPosition = $siblings[$id]->position;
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

    /**
     * Put back any row left on a parked 10000 number after a failed
     * reorder. Groups that still hold a parked number are rewritten
     * from their current position order.
     */
    public function repairParkedNumbers(AuditSection $section, ?string $userId = null): void
    {
        DB::transaction(function () use ($section, $userId) {
            $areas = Area::query()
                ->where('audit_section_id', $section->id)
                ->get();

            $rootIds = $areas->whereNull('parent_id')->pluck('id')->all();
            $this->repairAreaGroup($section, null, $userId);
            foreach ($rootIds as $rootId) {
                $this->repairAreaGroup($section, $rootId, $userId);
            }

            foreach ($areas as $area) {
                $this->repairItemGroup($area, $userId);
            }
        });
    }

    /**
     * @return Collection<string, Area>
     */
    private function areaSiblings(string $sectionId, ?string $parentId): Collection
    {
        $query = Area::query()->where('audit_section_id', $sectionId);
        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        return $query->get()->keyBy('id');
    }

    /**
     * @param  class-string<Area|Item>  $model
     * @param  array<int, string>  $orderedIds
     */
    private function parkNumbers(string $model, array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            $model::query()->whereKey($id)->update(['number' => self::PARK_OFFSET + $index]);
        }
    }

    private function repairAreaGroup(AuditSection $section, ?string $parentId, ?string $userId): void
    {
        $siblings = $this->areaSiblings($section->id, $parentId);
        if ($siblings->every(fn (Area $area) => $area->number < self::PARK_OFFSET)) {
            return;
        }

        $orderedIds = $siblings
            ->sortBy(fn (Area $area) => $area->position, SORT_STRING)
            ->pluck('id')
            ->values()
            ->all();

        $this->reorderAreas($section, $parentId, $orderedIds, $userId);
    }

    private function repairItemGroup(Area $area, ?string $userId): void
    {
        $siblings = Item::query()->where('area_id', $area->id)->get();
        if ($siblings->every(fn (Item $item) => $item->number < self::PARK_OFFSET)) {
            return;
        }

        $orderedIds = $siblings
            ->sortBy(fn (Item $item) => $item->position, SORT_STRING)
            ->pluck('id')
            ->values()
            ->all();

        $this->reorderItems($area, $orderedIds, $userId);
    }
}
