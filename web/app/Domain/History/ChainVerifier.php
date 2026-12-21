<?php

namespace App\Domain\History;

use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\AuditSection;
use App\Models\ChangeEvent;
use Carbon\CarbonInterface;

/**
 * Re-walks the change_event chain for one audit_section and confirms
 * every row's hash matches sha256(canonical_json || prev_hash).
 *
 * Any mismatch is a serious incident: either someone bypassed the
 * append-only grants (dpw_owner only; bug in the app) or a disk-level
 * corruption occurred. Caller logs + alerts on the returned list.
 */
final class ChainVerifier
{
    /**
     * @return list<array{section_id: string, seq: int, reason: string}>
     */
    public function verifySection(string $auditSectionId): array
    {
        $events = ChangeEvent::query()
            ->withoutGlobalScopes()
            ->where('audit_section_id', $auditSectionId)
            ->orderBy('seq')
            ->get();

        $issues = [];
        $prevHash = null;

        foreach ($events as $event) {
            /** @var ChangeEventAction $action */
            $action = $event->action;
            /** @var ChangeEventSource $source */
            $source = $event->source;
            /** @var CarbonInterface|null $clientAt */
            $clientAt = $event->client_at;

            if ($event->prev_hash !== $prevHash) {
                $issues[] = [
                    'section_id' => $auditSectionId,
                    'seq' => (int) $event->seq,
                    'reason' => sprintf(
                        'prev_hash drift: row says %s, chain says %s',
                        $event->prev_hash ?? 'null',
                        $prevHash ?? 'null'
                    ),
                ];
            }

            $canonical = [
                'action' => $action->value,
                'audit_section_id' => $event->audit_section_id,
                'client_at' => $clientAt?->format('Y-m-d\TH:i:s.uP'),
                'device_id' => $event->device_id,
                'entity_id' => $event->entity_id,
                'entity_type' => $event->entity_type,
                'field' => $event->field,
                'new_value' => $event->new_value,
                'old_value' => $event->old_value,
                'seq' => (int) $event->seq,
                'source' => $source->value,
                'tenant_id' => $event->tenant_id,
                'user_id' => $event->user_id,
            ];
            $recomputed = hash('sha256', CanonicalJson::encode($canonical).($prevHash ?? ''));

            if (! hash_equals($event->hash, $recomputed)) {
                $issues[] = [
                    'section_id' => $auditSectionId,
                    'seq' => (int) $event->seq,
                    'reason' => sprintf('hash mismatch: stored %s, recomputed %s', $event->hash, $recomputed),
                ];
            }

            $prevHash = $event->hash;
        }

        return $issues;
    }

    /**
     * Walk every audit_section across every tenant. Used by the nightly
     * schedule.
     *
     * @return list<array{section_id: string, seq: int, reason: string}>
     */
    public function verifyAll(): array
    {
        $all = [];
        AuditSection::query()
            ->withoutGlobalScopes()
            ->select('id')
            ->orderBy('id')
            ->chunk(100, function ($rows) use (&$all) {
                foreach ($rows as $row) {
                    foreach ($this->verifySection($row->id) as $issue) {
                        $all[] = $issue;
                    }
                }
            });

        return $all;
    }
}
