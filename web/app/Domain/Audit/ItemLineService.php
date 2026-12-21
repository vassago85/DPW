<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\Audit\ItemLineType;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Item;
use App\Models\ItemLine;
use Illuminate\Support\Facades\DB;

/**
 * Write path for item lines. Line numbers are never stored; they are
 * the 1-based order of `position` (DOMAIN section 2).
 */
final class ItemLineService
{
    public function __construct(private readonly ChangeLogger $changes) {}

    public function create(
        Item $item,
        ItemLineType $type,
        string $text,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $photoRefId = null,
    ): ItemLine {
        return DB::transaction(function () use ($item, $type, $text, $source, $userId, $photoRefId) {
            $lastPosition = FractionalIndex::max(
                ItemLine::query()
                    ->withoutGlobalScopes()
                    ->where('item_id', $item->id)
                    ->whereNull('deleted_at')
                    ->pluck('position')
            );

            $line = new ItemLine;
            $line->tenant_id = $item->tenant_id;
            $line->item_id = $item->id;
            $line->position = FractionalIndex::between($lastPosition, null);
            $line->type = $type;
            $line->text = $text;
            $line->photo_ref_id = $photoRefId;
            $line->save();

            $this->changes->record(
                auditSectionId: $item->audit_section_id,
                action: ChangeEventAction::Create,
                entityType: 'item_line',
                entityId: $line->id,
                newValue: [
                    'item_id' => $item->id,
                    'type' => $type->value,
                    'text' => $text,
                    'position' => $line->position,
                    'photo_ref_id' => $photoRefId,
                ],
                source: $source,
                userId: $userId,
            );

            return $line->refresh();
        });
    }
}
