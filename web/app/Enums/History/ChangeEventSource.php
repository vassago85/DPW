<?php

namespace App\Enums\History;

/**
 * Where a change came from (DOMAIN 3.5).
 *
 * phone: through sync push from the Android app.
 * web: directly from the Filament panel or Livewire viewer.
 * system: background jobs (publishing snapshot, renumber, etc).
 * import: carry-over from a previous audit or a one-off W4 import.
 */
enum ChangeEventSource: string
{
    case Phone = 'phone';
    case Web = 'web';
    case System = 'system';
    case Import = 'import';
}
