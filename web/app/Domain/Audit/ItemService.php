<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\Audit\ItemCarryStatus;
use App\Enums\Audit\ItemStatus;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Area;
use App\Models\Item;
use App\Models\Rating;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Write path for items (DOMAIN §3.4). create(), rate(), setUnits() each
 * run inside one transaction with the matching change_event.
 *
 * Items are identified by (area, number). A short name is optional and
 * is what setup and the phone show while the finding is being written.
 * structure_key (DOMAIN §9.5) is a uuid assigned on creation and stays
 * constant when the item is carried forward into next year's audit, so
 * trends match like for like.
 */
final class ItemService
{
    public function __construct(private readonly ChangeLogger $changes) {}

    /**
     * @param  array<int, string>  $unitIds
     */
    public function create(
        Area $area,
        array $unitIds = [],
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
        ?int $number = null,
        ItemCarryStatus $carryStatus = ItemCarryStatus::New,
        ?string $sourceItemId = null,
        ?string $structureKey = null,
        ?string $ratingId = null,
        ?string $position = null,
        ?string $id = null,
    ): Item {
        return DB::transaction(function () use ($area, $unitIds, $source, $userId, $deviceId, $number, $carryStatus, $sourceItemId, $structureKey, $ratingId, $position, $id) {
            $write = function (int $assigned) use ($area, $unitIds, $source, $userId, $deviceId, $carryStatus, $sourceItemId, $structureKey, $ratingId, $position, $id) {
                $lastPosition = FractionalIndex::max(
                    Item::query()
                        ->withoutGlobalScopes()
                        ->where('area_id', $area->id)
                        ->whereNull('deleted_at')
                        ->pluck('position')
                );

                $item = new Item;
                if ($id !== null) {
                    $item->id = $id;
                }
                $item->tenant_id = $area->tenant_id;
                $item->audit_section_id = $area->audit_section_id;
                $item->area_id = $area->id;
                $item->number = $assigned;
                $item->unit_ids = $unitIds;
                $item->rating_id = $ratingId;
                $item->position = $position ?? FractionalIndex::between($lastPosition, null);
                $item->status = ItemStatus::Draft;
                $item->carry_status = $carryStatus;
                $item->source_item_id = $sourceItemId;
                $item->structure_key = $structureKey ?? (string) Str::uuid();
                $item->save();

                $this->changes->record(
                    auditSectionId: $area->audit_section_id,
                    action: ChangeEventAction::Create,
                    entityType: 'item',
                    entityId: $item->id,
                    newValue: [
                        'number' => $item->number,
                        'area_id' => $item->area_id,
                        'position' => $item->position,
                        'status' => $item->status->value,
                        'carry_status' => $item->carry_status->value,
                        'structure_key' => $item->structure_key,
                        'unit_ids' => $item->unit_ids,
                        'source_item_id' => $item->source_item_id,
                        'rating_id' => $item->rating_id,
                    ],
                    source: $source,
                    userId: $userId,
                    deviceId: $deviceId,
                );

                return $item->refresh();
            };

            if ($number !== null) {
                $taken = Item::query()
                    ->withoutGlobalScopes()
                    ->where('area_id', $area->id)
                    ->where('number', $number)
                    ->whereNull('deleted_at')
                    ->exists();

                if ($taken) {
                    throw new \RuntimeException("Item number {$number} is already used in this area.");
                }

                return $write($number);
            }

            return Numbering::forItem($area->id)->nextFree($write);
        });
    }

    public function rate(
        Item $item,
        ?Rating $rating,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
    ): Item {
        return DB::transaction(function () use ($item, $rating, $source, $userId, $deviceId) {
            $oldRatingId = $item->rating_id;
            $newRatingId = $rating?->id;

            if ($oldRatingId === $newRatingId) {
                return $item;
            }

            $item->rating_id = $newRatingId;
            $item->save();

            $this->changes->record(
                auditSectionId: $item->audit_section_id,
                action: ChangeEventAction::Update,
                entityType: 'item',
                entityId: $item->id,
                oldValue: ['rating_id' => $oldRatingId],
                newValue: ['rating_id' => $newRatingId],
                field: 'rating_id',
                source: $source,
                userId: $userId,
                deviceId: $deviceId,
            );

            return $item->refresh();
        });
    }

    /**
     * @param  array<int, string>  $unitIds
     */
    public function setUnits(
        Item $item,
        array $unitIds,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
    ): Item {
        return DB::transaction(function () use ($item, $unitIds, $source, $userId, $deviceId) {
            $old = array_values($item->unit_ids ?? []);
            $next = array_values(array_unique($unitIds));
            sort($old);
            $sortedNext = $next;
            sort($sortedNext);

            if ($old === $sortedNext) {
                return $item;
            }

            $item->unit_ids = $next;
            $item->save();

            $this->changes->record(
                auditSectionId: $item->audit_section_id,
                action: ChangeEventAction::Update,
                entityType: 'item',
                entityId: $item->id,
                oldValue: ['unit_ids' => $old],
                newValue: ['unit_ids' => $next],
                field: 'unit_ids',
                source: $source,
                userId: $userId,
                deviceId: $deviceId,
            );

            return $item->refresh();
        });
    }

    public function moveTo(
        Item $item,
        Area $area,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
    ): Item {
        return DB::transaction(function () use ($item, $area, $source, $userId, $deviceId) {
            if ($item->audit_section_id !== $area->audit_section_id) {
                throw new \RuntimeException('An item can only move inside its own audit section.');
            }

            if ($item->area_id === $area->id) {
                return $item;
            }

            $oldAreaId = $item->area_id;
            $oldNumber = $item->number;
            $taken = Item::query()
                ->withoutGlobalScopes()
                ->where('area_id', $area->id)
                ->where('number', $item->number)
                ->whereNull('deleted_at')
                ->exists();

            $write = function (int $number) use ($item, $area, $oldAreaId, $oldNumber, $source, $userId, $deviceId) {
                $item->area_id = $area->id;
                $item->number = $number;
                $item->save();

                $this->changes->record(
                    auditSectionId: $item->audit_section_id,
                    action: ChangeEventAction::Update,
                    entityType: 'item',
                    entityId: $item->id,
                    oldValue: ['area_id' => $oldAreaId, 'number' => $oldNumber],
                    newValue: ['area_id' => $item->area_id, 'number' => $item->number],
                    field: 'area_id',
                    source: $source,
                    userId: $userId,
                    deviceId: $deviceId,
                );

                return $item->refresh();
            };

            if ($taken) {
                return Numbering::forItem($area->id)->nextFree($write);
            }

            return $write($oldNumber);
        });
    }

    public function rename(
        Item $item,
        ?string $name,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
    ): Item {
        return DB::transaction(function () use ($item, $name, $source, $userId, $deviceId) {
            $next = $name === null ? null : trim($name);
            if ($next === '') {
                $next = null;
            }

            $old = $item->name;
            if ($old === $next) {
                return $item;
            }

            $item->name = $next;
            $item->save();

            $this->changes->record(
                auditSectionId: $item->audit_section_id,
                action: ChangeEventAction::Update,
                entityType: 'item',
                entityId: $item->id,
                oldValue: ['name' => $old],
                newValue: ['name' => $next],
                field: 'name',
                source: $source,
                userId: $userId,
                deviceId: $deviceId,
            );

            return $item->refresh();
        });
    }

    public function remove(
        Item $item,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
    ): void {
        DB::transaction(function () use ($item, $source, $userId, $deviceId) {
            $areaId = $item->area_id;
            $sectionId = $item->audit_section_id;
            $oldNumber = $item->number;
            $oldName = $item->name;

            foreach ($item->photos as $photo) {
                $photo->marks()->delete();
                $photo->delete();
            }
            $item->lines()->delete();

            // Soft-deleted rows still occupy the unique (area, number) key.
            $parked = (int) Item::query()->withoutGlobalScopes()->where('area_id', $areaId)->max('number');
            $item->number = max(30000, $parked + 1);
            $item->save();
            $item->delete();

            $this->changes->record(
                auditSectionId: $sectionId,
                action: ChangeEventAction::Delete,
                entityType: 'item',
                entityId: $item->id,
                oldValue: ['number' => $oldNumber, 'name' => $oldName, 'area_id' => $areaId],
                source: $source,
                userId: $userId,
                deviceId: $deviceId,
            );

            $remaining = Item::query()
                ->where('area_id', $areaId)
                ->get()
                ->sort(fn (Item $a, Item $b) => strcmp($a->position, $b->position) ?: ($a->number <=> $b->number))
                ->pluck('id')
                ->values()
                ->all();

            if ($remaining !== []) {
                $area = Area::query()->findOrFail($areaId);
                app(ReorderStructureService::class)->reorderItems($area, $remaining, $userId);
            }
        });
    }
}
