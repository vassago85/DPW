<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B2 step 17: change_events is append-only at the database level. The
 * dpw_app role, which the running containers use, is granted INSERT and
 * SELECT only. Any attempt to UPDATE, DELETE or TRUNCATE comes back as
 * a `permission denied` error from the database.
 *
 * Also locks the sequence behind change_events.id so the bigserial
 * can't be reset. The id and seq indexes stay; row-level RLS could
 * further pin per-tenant scope in a later phase.
 *
 * On Laragon one person may own both roles; we still issue the revoke
 * so the test that inserts and then fails to update works locally too.
 */
return new class extends Migration
{
    public function up(): void
    {
        // dpw_app can read and append, nothing else.
        DB::statement('GRANT SELECT, INSERT ON change_events TO dpw_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE, REFERENCES, TRIGGER ON change_events FROM dpw_app');

        // Lock the id sequence so dpw_app cannot setval() it.
        DB::statement('REVOKE ALL ON SEQUENCE change_events_id_seq FROM dpw_app');
        DB::statement('GRANT USAGE, SELECT ON SEQUENCE change_events_id_seq TO dpw_app');
    }

    public function down(): void
    {
        // Undo the restriction (never used in prod; present for parity).
        DB::statement('GRANT UPDATE, DELETE, TRUNCATE ON change_events TO dpw_app');
        DB::statement('GRANT UPDATE ON SEQUENCE change_events_id_seq TO dpw_app');
    }
};
