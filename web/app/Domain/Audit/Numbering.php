<?php

namespace App\Domain\Audit;

use Illuminate\Support\Facades\DB;

/**
 * Pick the next free area or item number inside a scope (DOMAIN §3.4,
 * B2 step 10).
 *
 * The caller passes a scope descriptor that becomes the key for a
 * Postgres session-level advisory lock, so two concurrent "add item"
 * writes against the same audit_section cannot both grab the same
 * number and collide on the (audit_section_id, number) unique index.
 *
 * The lock is session-level on purpose: we release it with
 * pg_advisory_unlock when done so pooled connections do not leak the
 * lock between requests.
 *
 * Collisions that slip through (two web writers who skipped Numbering,
 * or a sync merge from the phone) raise ConflictStatus::needs_renumber
 * on a change_event with action=system_renumber; see B2 step 14.
 */
final class Numbering
{
    public function __construct(
        private readonly string $scopeKey,
        private readonly string $table,
        private readonly string $scopeColumn,
        private readonly string $scopeValue,
        private readonly string $numberColumn = 'number',
    ) {}

    public static function forArea(string $auditSectionId, ?string $parentId): self
    {
        $suffix = $parentId === null ? 'root' : 'sub:'.$parentId;

        return new self(
            scopeKey: 'area:'.$auditSectionId.':'.$suffix,
            table: 'areas',
            scopeColumn: $parentId === null ? 'audit_section_id' : 'parent_id',
            scopeValue: $parentId ?? $auditSectionId,
        );
    }

    public static function forItem(string $areaId): self
    {
        return new self(
            scopeKey: 'item:'.$areaId,
            table: 'items',
            scopeColumn: 'area_id',
            scopeValue: $areaId,
        );
    }

    /**
     * Inside an open transaction: take a transaction-scoped advisory
     * lock (auto-released on commit or rollback), read the max current
     * number in scope, return max+1 and pass it to the callback.
     *
     * We use pg_advisory_xact_lock so a thrown exception inside the
     * callback does not leave us trying to run pg_advisory_unlock on
     * an already-failed transaction (which Postgres rejects with 25P02
     * until the transaction ends).
     *
     * @template T
     *
     * @param  callable(int $number): T  $callback
     * @return T
     */
    public function nextFree(callable $callback): mixed
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Numbering::nextFree must be called inside an open transaction.');
        }

        $lockKey = self::keyToInt($this->scopeKey);

        DB::statement('SELECT pg_advisory_xact_lock(?)', [$lockKey]);

        $max = (int) DB::table($this->table)
            ->where($this->scopeColumn, $this->scopeValue)
            ->whereNull('deleted_at')
            ->max($this->numberColumn);

        return $callback($max + 1);
    }

    /**
     * Stable string -> signed int64 for pg_advisory_lock. Not a
     * perfect hash but collisions are safe: two different scopes that
     * happen to collide just serialise with each other, no data
     * corruption.
     */
    private static function keyToInt(string $key): int
    {
        $hash = hash('sha256', $key, true);
        $bytes = substr($hash, 0, 8);
        $unpacked = unpack('q', $bytes);

        return $unpacked === false ? 0 : (int) $unpacked[1];
    }
}
