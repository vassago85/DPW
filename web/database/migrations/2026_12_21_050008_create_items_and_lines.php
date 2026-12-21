<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 8: items (findings) and their lines (defects, actions,
 * recommendations, risk, reference).
 *
 * structure_key is added here from day one (DOMAIN 9.5) so the extras'
 * trends work matches like-for-like. It is a uuid and stays constant
 * when the item is carried to a new audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('area_id')->constrained('areas')->cascadeOnDelete(); // area or sub-area
            $t->smallInteger('number');
            $t->foreignUuid('rating_id')->nullable()->constrained('ratings')->nullOnDelete();
            $t->jsonb('unit_ids')->default('[]'); // array of unit uuids
            $t->string('status');                 // Enums\Audit\ItemStatus
            $t->string('carry_status')->default('new'); // Enums\Audit\ItemCarryStatus
            $t->uuid('source_item_id')->nullable(); // self-FK added after create
            $t->string('position');               // fractional index
            $t->uuid('structure_key');            // DOMAIN 9.5

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('created_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->timestampTz('client_created_at')->nullable();
            $t->timestampTz('client_updated_at')->nullable();

            $t->timestampsTz();
            $t->softDeletesTz();

            $t->unique(['audit_section_id', 'area_id', 'number']);
            $t->index(['audit_section_id', 'status']);
            $t->index(['structure_key']);
            $t->index(['version']);
        });

        Schema::table('items', function (Blueprint $t) {
            $t->foreign('source_item_id')->references('id')->on('items')->nullOnDelete();
        });

        Schema::create('item_lines', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('item_id')->constrained()->cascadeOnDelete();
            $t->string('position');               // fractional index
            $t->string('type');                   // Enums\Audit\ItemLineType
            $t->text('text');
            $t->foreignUuid('standard_id')->nullable()->constrained('standards')->nullOnDelete();
            $t->string('timeframe_text')->nullable();
            $t->decimal('timeframe_years', 4, 2)->nullable();
            // photo_ref_id is forward-referenced (photos table comes in
            // step 9). Add the FK in step 9's migration to avoid an
            // unresolved reference during initial migrate.
            $t->uuid('photo_ref_id')->nullable();

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('created_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->timestampTz('client_created_at')->nullable();
            $t->timestampTz('client_updated_at')->nullable();

            $t->timestampsTz();
            $t->softDeletesTz();

            $t->index(['item_id', 'position']);
            $t->index(['version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_lines');
        Schema::dropIfExists('items');
    }
};
