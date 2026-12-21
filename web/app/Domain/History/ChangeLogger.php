<?php

namespace App\Domain\History;

use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\ChangeEvent;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Append one change_event with chain hashing (DOMAIN §3.5, B2 step 11).
 *
 * Contract:
 *   1. Caller is already inside a DB transaction (the domain service's
 *      tx that also wrote the actual data). We assert that.
 *   2. We take a row lock on the audit_sections row to serialize all
 *      writes landing against this section, so prev_hash stays honest
 *      even with concurrent web + sync writes.
 *   3. We read the previous hash, grab a new seq from dpw_seq, build
 *      the canonical event body, chain-hash it, and INSERT.
 *   4. op_id is UNIQUE; a repeated sync op gets a 23505 and the caller
 *      treats the write as idempotent.
 *
 * Only dpw_owner can ever UPDATE/DELETE/TRUNCATE this table (migration
 * 2026_12_21_050017). dpw_app may INSERT and SELECT only.
 */
final class ChangeLogger
{
    public function __construct(private readonly TenantContext $tenants) {}

    /**
     * Record one event. Returns the stored ChangeEvent.
     *
     * @param  array<string, mixed>|null  $oldValue
     * @param  array<string, mixed>|null  $newValue
     * @param  array<string, mixed>|null  $meta
     */
    public function record(
        string $auditSectionId,
        ChangeEventAction $action,
        string $entityType,
        string $entityId,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $field = null,
        ChangeEventSource $source = ChangeEventSource::Web,
        ?string $userId = null,
        ?string $deviceId = null,
        ?string $opId = null,
        ?array $meta = null,
        ?\DateTimeInterface $clientAt = null,
    ): ChangeEvent {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException(
                'ChangeLogger::record must be called inside an open transaction so the lock + insert are one unit.'
            );
        }

        // Row lock on the section — serialises writers on this section.
        DB::table('audit_sections')
            ->where('id', $auditSectionId)
            ->lockForUpdate()
            ->select('id')
            ->first();

        $prevHash = DB::table('change_events')
            ->where('audit_section_id', $auditSectionId)
            ->orderByDesc('seq')
            ->limit(1)
            ->value('hash');

        $seq = (int) DB::selectOne("SELECT nextval('dpw_seq') AS v")->v;

        $tenantId = $this->tenants->requireId();
        $userId ??= auth()->id();
        $serverAt = now();

        $canonical = [
            'action' => $action->value,
            'audit_section_id' => $auditSectionId,
            'client_at' => $clientAt?->format('Y-m-d\TH:i:s.uP'),
            'device_id' => $deviceId,
            'entity_id' => $entityId,
            'entity_type' => $entityType,
            'field' => $field,
            'new_value' => $newValue,
            'old_value' => $oldValue,
            'seq' => $seq,
            'source' => $source->value,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ];

        $canonicalJson = CanonicalJson::encode($canonical);
        $hash = hash('sha256', $canonicalJson.($prevHash ?? ''));

        $event = new ChangeEvent;
        $event->forceFill([
            'tenant_id' => $tenantId,
            'audit_section_id' => $auditSectionId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'field' => $field,
            'seq' => $seq,
            'user_id' => $userId,
            'device_id' => $deviceId,
            'source' => $source,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'meta' => $meta,
            'prev_hash' => $prevHash,
            'hash' => $hash,
            'op_id' => $opId,
            'client_at' => $clientAt,
            'server_at' => $serverAt,
        ]);
        $event->save();

        return $event;
    }
}
