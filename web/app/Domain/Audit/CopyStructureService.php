<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\Audit\AreaOrigin;
use App\Enums\Audit\ItemCarryStatus;
use App\Enums\Audit\PhotoAssignment;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Area;
use App\Models\Audit;
use App\Models\AuditSection;
use App\Models\Item;
use App\Models\ItemLine;
use App\Models\Mark;
use App\Models\Photo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Copy last year's areas, items, lines, photos and marks into a new
 * section (W4b). Numbers stay as last year. Items land as
 * carried_unchecked with source ids so review can compare like for like.
 */
final class CopyStructureService
{
    public function __construct(
        private readonly AreaService $areas,
        private readonly ItemService $items,
        private readonly ItemLineService $lines,
        private readonly PhotoFileStore $files,
        private readonly ChangeLogger $changes,
    ) {}

    public function copy(AuditSection $target, ?string $userId = null): AuditSection
    {
        return DB::transaction(function () use ($target, $userId) {
            if (Area::query()->where('audit_section_id', $target->id)->exists()) {
                throw new RuntimeException('This section already has areas. Copy is only for an empty section.');
            }

            $source = $this->sourceSection($target);
            if ($source === null) {
                throw new RuntimeException('No matching section was found on the previous audit.');
            }

            $areaMap = [];
            $itemMap = [];
            $lineMap = [];
            $photoMap = [];

            $roots = Area::query()
                ->where('audit_section_id', $source->id)
                ->whereNull('parent_id')
                ->get()
                ->sortBy(fn (Area $area) => $area->position, SORT_STRING)
                ->values();

            foreach ($roots as $root) {
                $areaMap[$root->id] = $this->copyArea($target, $root, null, $userId);
                $this->copyItems($target, $root, $areaMap[$root->id], $itemMap, $userId);

                $children = Area::query()
                    ->where('parent_id', $root->id)
                    ->get()
                    ->sortBy(fn (Area $area) => $area->position, SORT_STRING)
                    ->values();

                foreach ($children as $child) {
                    $areaMap[$child->id] = $this->copyArea($target, $child, $areaMap[$root->id]->id, $userId);
                    $this->copyItems($target, $child, $areaMap[$child->id], $itemMap, $userId);
                }
            }

            $photos = Photo::query()
                ->where('audit_section_id', $source->id)
                ->get()
                ->sortBy(fn (Photo $photo) => $photo->position, SORT_STRING)
                ->values();

            foreach ($photos as $photo) {
                $photoMap[$photo->id] = $this->copyPhoto($target, $photo, $areaMap, $itemMap, $userId);
            }

            foreach ($itemMap as $oldItemId => $newItem) {
                $oldLines = ItemLine::query()->where('item_id', $oldItemId)->get()->sortBy(fn (ItemLine $line) => $line->position, SORT_STRING);
                foreach ($oldLines as $oldLine) {
                    $newRef = $oldLine->photo_ref_id !== null
                        ? ($photoMap[$oldLine->photo_ref_id]->id ?? null)
                        : null;
                    $lineMap[$oldLine->id] = $this->lines->create(
                        item: $newItem,
                        type: $oldLine->type,
                        text: $oldLine->text,
                        source: ChangeEventSource::Import,
                        userId: $userId,
                        photoRefId: $newRef,
                    );
                }
            }

            foreach ($photoMap as $oldPhotoId => $newPhoto) {
                $marks = Mark::query()->where('photo_id', $oldPhotoId)->get()->sortBy(fn (Mark $mark) => $mark->position, SORT_STRING);
                foreach ($marks as $mark) {
                    $this->copyMark($newPhoto, $mark, $lineMap, $userId);
                }
            }

            $target->source_section_id = $source->id;
            $target->save();

            return $target->refresh();
        });
    }

    public function sourceSection(AuditSection $target): ?AuditSection
    {
        $audit = Audit::query()->find($target->audit_id);
        if ($audit?->previous_audit_id === null) {
            return null;
        }

        return AuditSection::query()
            ->where('audit_id', $audit->previous_audit_id)
            ->where('section_template_id', $target->section_template_id)
            ->first();
    }

    private function copyArea(AuditSection $target, Area $source, ?string $parentId, ?string $userId): Area
    {
        return $this->areas->create(
            section: $target,
            name: $source->name,
            parentId: $parentId,
            origin: AreaOrigin::Carried,
            source: ChangeEventSource::Import,
            userId: $userId,
            number: $source->number,
            sourceAreaId: $source->id,
            position: $source->position,
        );
    }

    /**
     * @param  array<string, Item>  $itemMap
     */
    private function copyItems(AuditSection $target, Area $sourceArea, Area $newArea, array &$itemMap, ?string $userId): void
    {
        $items = Item::query()->where('area_id', $sourceArea->id)->get()->sortBy(fn (Item $item) => $item->position, SORT_STRING);
        foreach ($items as $item) {
            $itemMap[$item->id] = $this->items->create(
                area: $newArea,
                unitIds: $item->unit_ids ?? [],
                source: ChangeEventSource::Import,
                userId: $userId,
                number: $item->number,
                carryStatus: ItemCarryStatus::CarriedUnchecked,
                sourceItemId: $item->id,
                structureKey: $item->structure_key,
                ratingId: $item->rating_id,
                position: $item->position,
            );
        }
    }

    /**
     * @param  array<string, Area>  $areaMap
     * @param  array<string, Item>  $itemMap
     */
    private function copyPhoto(AuditSection $target, Photo $photo, array $areaMap, array $itemMap, ?string $userId): Photo
    {
        $extension = pathinfo($photo->storage_key, PATHINFO_EXTENSION) ?: 'jpg';
        $stored = $this->files->copy($photo->storage_key, $extension);

        $copy = new Photo;
        $copy->tenant_id = $target->tenant_id;
        $copy->audit_section_id = $target->id;
        $copy->item_id = $photo->item_id !== null ? ($itemMap[$photo->item_id]->id ?? null) : null;
        $copy->area_id = $photo->area_id !== null ? ($areaMap[$photo->area_id]->id ?? null) : null;
        $copy->kind = $photo->kind;
        $copy->position = $photo->position;
        $copy->storage_key = $stored['storage_key'] ?? ('photos/missing-'.$photo->id.'.'.$extension);
        $copy->sha256 = $stored['sha256'] ?? $photo->sha256;
        $copy->width = $stored['width'] ?? $photo->width;
        $copy->height = $stored['height'] ?? $photo->height;
        $copy->mime = $stored['mime'] ?? $photo->mime;
        $copy->bytes = $stored['bytes'] ?? $photo->bytes;
        $copy->taken_at = $photo->taken_at;
        $copy->gps_lat = $photo->gps_lat;
        $copy->gps_lng = $photo->gps_lng;
        $copy->upload_status = $photo->upload_status;
        $copy->source_photo_id = $photo->id;
        $copy->assignment = $photo->assignment ?? PhotoAssignment::Assigned;
        $copy->save();

        $this->changes->record(
            auditSectionId: $target->id,
            action: ChangeEventAction::Create,
            entityType: 'photo',
            entityId: $copy->id,
            newValue: [
                'source_photo_id' => $photo->id,
                'storage_key' => $copy->storage_key,
                'item_id' => $copy->item_id,
                'area_id' => $copy->area_id,
            ],
            source: ChangeEventSource::Import,
            userId: $userId,
        );

        return $copy->refresh();
    }

    /**
     * @param  array<string, ItemLine>  $lineMap
     */
    private function copyMark(Photo $photo, Mark $mark, array $lineMap, ?string $userId): void
    {
        $copy = new Mark;
        $copy->tenant_id = $photo->tenant_id;
        $copy->photo_id = $photo->id;
        $copy->shape = $mark->shape;
        $copy->colour = $mark->colour;
        $copy->outline = $mark->outline;
        $copy->geometry = $mark->geometry;
        $copy->stroke = $mark->stroke;
        $copy->line_id = $mark->line_id !== null ? ($lineMap[$mark->line_id]->id ?? null) : null;
        $copy->position = $mark->position;
        $copy->save();

        $sectionId = $photo->audit_section_id;
        if ($sectionId === null) {
            return;
        }

        $this->changes->record(
            auditSectionId: $sectionId,
            action: ChangeEventAction::Create,
            entityType: 'mark',
            entityId: $copy->id,
            newValue: [
                'photo_id' => $photo->id,
                'shape' => $mark->shape->value,
                'line_id' => $copy->line_id,
            ],
            source: ChangeEventSource::Import,
            userId: $userId,
        );
    }
}
