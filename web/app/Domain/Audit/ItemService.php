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
 * Items have no name column — they are identified by (area, number).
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
    ): Item {
        return DB::transaction(function () use ($area, $unitIds, $source, $userId, $deviceId, $number, $carryStatus, $sourceItemId, $structureKey, $ratingId, $position) {
            $write = function (int $assigned) use ($area, $unitIds, $source, $userId, $deviceId, $carryStatus, $sourceItemId, $structureKey, $ratingId, $position) {
                $lastPosition = FractionalIndex::max(
                    Item::query()
                        ->withoutGlobalScopes()
                        ->where('area_id', $area->id)
                        ->whereNull('deleted_at')
                        ->pluck('position')
                );

                $item = new Item;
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
}
