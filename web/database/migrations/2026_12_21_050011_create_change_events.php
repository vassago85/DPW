<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 11: change_events is the one audit trail. Every change to
 * audit data goes through ChangeLogger (W2 service) and writes exactly
 * one row here inside the same transaction as the write.
 *
 * Append-only is enforced in two places:
 *   - the dpw_app role is revoked UPDATE/DELETE/TRUNCATE in B2 step 17;
 *   - no model exposes this table for update at all.
 *
 * prev_hash + hash build a sha256 chain per audit_section so any later
 * tamper is detectable by VerifyChains (B4).
 *
 * seq uses the shared dpw_seq so change_events order is comparable with
 * every other syncable row's version.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_events', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->bigInteger('seq')->unique(); // from dpw_seq
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->nullable()->constrained('audit_sections')->nullOnDelete();
            $t->string('entity_type');       // e.g. 'items', 'areas'
            $t->uuid('entity_id');
            $t->string('field')->nullable(); // null for create and delete
            $t->string('action');            // Enums\History\ChangeEventAction
            $t->jsonb('old_value')->nullable();
            $t->jsonb('new_value')->nullable();
            $t->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->string('source');            // Enums\History\ChangeEventSource
            $t->timestampTz('client_at')->nullable();
            $t->timestampTz('server_at')->useCurrent();
            $t->uuid('op_id')->nullable();
            $t->string('prev_hash', 64)->nullable();
            $t->string('hash', 64);

            // Optional: quick-capture meta (DOMAIN 9.1 + X3).
            $t->jsonb('meta')->nullable();

            $t->unique('op_id');
            $t->index(['entity_type', 'entity_id']);
            $t->index(['audit_section_id', 'seq']);
            $t->index(['tenant_id', 'server_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_events');
    }
};
