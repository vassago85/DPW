<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 7: areas and sub-areas, stored in one self-referencing table.
 *
 * One level of nesting only (DOMAIN 3.2 and spec decision in README).
 * Enforced by both:
 *   - a service-layer check in AreaService (friendlier error message);
 *   - the DB trigger below (catches any direct insert that bypasses
 *     the service, including a bad sync push or an admin console edit).
 *
 * Common columns on every syncable row (DOMAIN 3) live on this and
 * every following migration: version from dpw_seq, client-side times,
 * created_by / updated_by, created_device_id. Set these on every table
 * rather than rely on a trait because the DB is the source of truth.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->uuid('parent_id')->nullable();      // self-FK added after create
            $t->smallInteger('number');
            $t->string('name');
            $t->string('asset_tag')->nullable();
            $t->string('swl')->nullable(); // safe working load, free text
            $t->string('position');         // fractional index
            $t->uuid('source_area_id')->nullable(); // self-FK added after create
            $t->string('origin');           // Enums\Audit\AreaOrigin

            // Syncable columns (DOMAIN section 3).
            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('created_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->timestampTz('client_created_at')->nullable();
            $t->timestampTz('client_updated_at')->nullable();

            $t->timestampsTz();
            $t->softDeletesTz();

            $t->unique(['audit_section_id', 'parent_id', 'number']);
            $t->index(['audit_section_id', 'parent_id']);
            $t->index(['version']);
        });

        // Self-references, after the table and its PK exist.
        Schema::table('areas', function (Blueprint $t) {
            $t->foreign('parent_id')->references('id')->on('areas')->cascadeOnDelete();
            $t->foreign('source_area_id')->references('id')->on('areas')->nullOnDelete();
        });

        // One-level trigger: if parent_id is not null, that parent must
        // itself have parent_id null.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION dpw_enforce_one_level_subarea()
            RETURNS TRIGGER AS $$
            DECLARE
                parent_parent uuid;
            BEGIN
                IF NEW.parent_id IS NULL THEN
                    RETURN NEW;
                END IF;

                SELECT parent_id INTO parent_parent
                FROM areas WHERE id = NEW.parent_id;

                IF parent_parent IS NOT NULL THEN
                    RAISE EXCEPTION 'areas: sub-area under a sub-area is not allowed (parent % is itself a sub-area)', NEW.parent_id
                        USING ERRCODE = 'check_violation';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::statement(<<<'SQL'
            CREATE TRIGGER dpw_areas_one_level
            BEFORE INSERT OR UPDATE OF parent_id ON areas
            FOR EACH ROW EXECUTE FUNCTION dpw_enforce_one_level_subarea();
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS dpw_areas_one_level ON areas');
        DB::statement('DROP FUNCTION IF EXISTS dpw_enforce_one_level_subarea()');
        Schema::dropIfExists('areas');
    }
};
