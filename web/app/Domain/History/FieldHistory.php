<?php

namespace App\Domain\History;

use App\Models\ChangeEvent;
use Illuminate\Support\Collection;

/**
 * Read one entity's chain of change events, optionally narrowed to one
 * field (e.g. "status" on an item). Used by the "History" side panel
 * in the audit UI (W4) and the chain-verification job (W2 §15).
 */
final class FieldHistory
{
    /**
     * @return Collection<int, ChangeEvent>
     */
    public function forEntity(string $entityType, string $entityId, ?string $fieldPath = null): Collection
    {
        $q = ChangeEvent::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('seq');

        if ($fieldPath !== null) {
            $q->where('field_path', $fieldPath);
        }

        return $q->get();
    }

    /**
     * @return Collection<int, ChangeEvent>
     */
    public function forAuditSection(string $auditSectionId): Collection
    {
        return ChangeEvent::query()
            ->where('audit_section_id', $auditSectionId)
            ->orderBy('seq')
            ->get();
    }
}
