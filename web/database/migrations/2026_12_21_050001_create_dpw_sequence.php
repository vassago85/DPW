<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B2 step 1: a single global PostgreSQL sequence used by Syncable for
 * `version` and by change_events for `seq`. Monotonic across the whole
 * tenant set so phones and web agree on sync cursor order.
 *
 * Grants USAGE/UPDATE/SELECT on dpw_seq to dpw_app so the app role can
 * call nextval(); ownership stays with the schema owner (dpw_owner).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE IF NOT EXISTS dpw_seq AS bigint START WITH 1 INCREMENT BY 1 NO CYCLE');

        // In the Docker prod setup migrations run as dpw_owner and the
        // runtime role is dpw_app. In local Pest with Laragon they may
        // happen to be the same role; the GRANT is still correct and
        // idempotent.
        DB::statement('GRANT USAGE, SELECT, UPDATE ON SEQUENCE dpw_seq TO dpw_app');
    }

    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS dpw_seq');
    }
};
