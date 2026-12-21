<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\Audit\AreaOrigin;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Area;
use App\Models\AuditSection;
use Illuminate\Support\Facades\DB;

/**
 * Write path for areas and sub-areas (DOMAIN §3.4, B2 steps 9–11).
 *
 * Every public method:
 *   1. Opens a transaction.
 *   2. Takes a Numbering advisory lock for the scope (section for
 *      root areas, parent area for sub-areas) so concurrent writers
 *      never collide on (audit_section_id, number).
 *   3. Writes the row via the Syncable-aware model (which stamps
 *      `version` from dpw_seq).
 *   4. Hands a change_event to ChangeLogger inside the same tx.
 */
final class AreaService
{
    public function __construct(private readonly ChangeLogger $changes) {}

    public function create(
        AuditSection $section,
        string $name,
        ?string $parentId = null,
        AreaOrigin $origin = AreaOrigin::AddedWeb,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
        ?int $number = null,
        ?string $sourceAreaId = null,
        ?string $position = null,
    ): Area {
        return DB::transaction(function () use ($section, $name, $parentId, $origin, $source, $userId, $deviceId, $number, $sourceAreaId, $position) {
            $write = function (int $assigned) use ($section, $name, $parentId, $origin, $source, $userId, $deviceId, $sourceAreaId, $position) {
                $siblingPosition = $this->lastPositionFor($section->id, $parentId);

                $area = new Area;
                $area->tenant_id = $section->tenant_id;
                $area->audit_section_id = $section->id;
                $area->parent_id = $parentId;
                $area->number = $assigned;
                $area->name = $name;
                $area->position = $position ?? FractionalIndex::between($siblingPosition, null);
                $area->origin = $origin;
                $area->source_area_id = $sourceAreaId;
                $area->save();

                $this->changes->record(
                    auditSectionId: $section->id,
                    action: ChangeEventAction::Create,
                    entityType: 'area',
                    entityId: $area->id,
                    newValue: [
                        'name' => $area->name,
                        'number' => $area->number,
                        'parent_id' => $area->parent_id,
                        'position' => $area->position,
                        'origin' => $area->origin->value,
                        'source_area_id' => $area->source_area_id,
                    ],
                    source: $source,
                    userId: $userId,
                    deviceId: $deviceId,
                );

                return $area->refresh();
            };

            if ($number !== null) {
                $takenQuery = Area::query()
                    ->withoutGlobalScopes()
                    ->where('audit_section_id', $section->id)
                    ->where('number', $number)
                    ->whereNull('deleted_at');

                if ($parentId === null) {
                    $takenQuery->whereNull('parent_id');
                } else {
                    $takenQuery->where('parent_id', $parentId);
                }

                $taken = $takenQuery->exists();

                if ($taken) {
                    throw new \RuntimeException("Area number {$number} is already used in this parent.");
                }

                return $write($number);
            }

            return Numbering::forArea($section->id, $parentId)->nextFree($write);
        });
    }

    public function rename(Area $area, string $newName, ChangeEventSource $source = ChangeEventSource::Web, ?string $userId = null, ?string $deviceId = null): Area
    {
        return DB::transaction(function () use ($area, $newName, $source, $userId, $deviceId) {
            $old = $area->name;
            $area->name = $newName;
            $area->save();

            $this->changes->record(
                auditSectionId: $area->audit_section_id,
                action: ChangeEventAction::Update,
                entityType: 'area',
                entityId: $area->id,
                oldValue: ['name' => $old],
                newValue: ['name' => $newName],
                field: 'name',
                source: $source,
                userId: $userId,
                deviceId: $deviceId,
            );

            return $area->refresh();
        });
    }

    private function lastPositionFor(string $sectionId, ?string $parentId): ?string
    {
        $q = Area::query()
            ->withoutGlobalScopes()
            ->where('audit_section_id', $sectionId)
            ->whereNull('deleted_at');

        if ($parentId === null) {
            $q->whereNull('parent_id');
        } else {
            $q->where('parent_id', $parentId);
        }

        return FractionalIndex::max($q->pluck('position'));
    }
}
