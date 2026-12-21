<?php

namespace App\Enums\History;

/**
 * Kind of change recorded in change_events (DOMAIN 3.5).
 *
 * Not every action carries field/old/new. create and delete leave
 * field null and put the full row in new_value / old_value. restore
 * writes the restored value as new_value. system_renumber comes from
 * Numbering collision resolution. conflict_resolve comes from a
 * reviewer picking a side in conflict resolution.
 */
enum ChangeEventAction: string
{
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Restore = 'restore';
    case SystemRenumber = 'system_renumber';
    case ConflictResolve = 'conflict_resolve';
}
