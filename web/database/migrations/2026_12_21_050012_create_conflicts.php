<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 12: same-field conflicts kept for the reviewer (DOMAIN 3.5).
 *
 * Offline edits merge per field; if two devices wrote to the same field
 * between syncs we keep both values in this table and the Review queue
 * (W7) presents a resolve action.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conflicts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->string('entity_type');
            $t->uuid('entity_id');
            $t->string('field');
            $t->jsonb('base_value')->nullable();
            $t->jsonb('server_value');
            $t->jsonb('incoming_value');
            $t->foreignUuid('incoming_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('incoming_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->foreignUuid('server_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status')->default('open'); // Enums\History\ConflictStatus
            $t->jsonb('resolved_value')->nullable();
            $t->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('resolved_at')->nullable();

            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['audit_section_id', 'status']);
            $t->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conflicts');
    }
};
