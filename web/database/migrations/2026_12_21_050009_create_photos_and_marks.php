<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 9: photos, resumable upload sessions, and photo marks.
 *
 * DOMAIN 3.2 says a photo attaches to exactly one of (item, area). The
 * extras (DOMAIN 9.2) relax this so unassigned quick-capture photos can
 * have both null; assignment then flips them to one of the two. The CHECK
 * here enforces the final shape.
 *
 * Also closes the forward reference from item_lines.photo_ref_id to
 * photos.id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('item_id')->nullable()->constrained('items')->cascadeOnDelete();
            $t->foreignUuid('area_id')->nullable()->constrained('areas')->cascadeOnDelete();
            // Quick capture (DOMAIN 9.2) adds audit_section_id so an
            // unassigned photo still knows where it belongs.
            $t->foreignUuid('audit_section_id')->nullable()->constrained('audit_sections')->cascadeOnDelete();
            $t->string('kind');          // Enums\Audit\PhotoKind
            $t->string('position');      // fractional index
            $t->string('storage_key');   // S3 key inside the dpw-photos bucket
            $t->string('sha256', 64);
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->string('mime', 64);
            $t->unsignedBigInteger('bytes');
            $t->timestampTz('taken_at')->nullable();
            $t->decimal('gps_lat', 9, 6)->nullable();
            $t->decimal('gps_lng', 9, 6)->nullable();
            $t->string('upload_status')->default('pending'); // Enums\Audit\PhotoUploadStatus
            $t->uuid('source_photo_id')->nullable(); // self-FK added after create

            // Quick capture (DOMAIN 9.2, step X2).
            $t->string('assignment')->default('assigned'); // unassigned, assigned, discarded
            $t->foreignUuid('area_hint_id')->nullable()->constrained('areas')->nullOnDelete();

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('created_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->timestampTz('client_created_at')->nullable();
            $t->timestampTz('client_updated_at')->nullable();

            $t->timestampsTz();
            $t->softDeletesTz();

            $t->unique(['storage_key']);
            $t->index(['audit_section_id', 'assignment']);
            $t->index(['item_id']);
            $t->index(['area_id']);
            $t->index(['version']);
        });

        Schema::table('photos', function (Blueprint $t) {
            $t->foreign('source_photo_id')->references('id')->on('photos')->nullOnDelete();
        });

        // Enforce the "exactly one owner unless unassigned" rule.
        DB::statement(<<<'SQL'
            ALTER TABLE photos
            ADD CONSTRAINT photos_exactly_one_owner_ck CHECK (
                (assignment = 'unassigned' AND item_id IS NULL AND area_id IS NULL)
                OR (assignment = 'discarded')
                OR (assignment = 'assigned' AND
                    ((item_id IS NOT NULL AND area_id IS NULL)
                     OR (item_id IS NULL AND area_id IS NOT NULL)))
            )
        SQL);

        // Close the forward reference from item_lines.photo_ref_id.
        Schema::table('item_lines', function (Blueprint $t) {
            $t->foreign('photo_ref_id')->references('id')->on('photos')->nullOnDelete();
        });

        Schema::create('photo_upload_sessions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('photo_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('device_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('bytes_uploaded')->default(0);
            $t->string('part_etag')->nullable(); // S3 multi-part upload id
            $t->timestampTz('started_at')->useCurrent();
            $t->timestampTz('finished_at')->nullable();
            $t->timestampsTz();
            $t->index(['tenant_id', 'finished_at']);
        });

        Schema::create('marks', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('photo_id')->constrained()->cascadeOnDelete();
            $t->string('shape');         // Enums\Audit\MarkShape
            $t->string('colour');        // Enums\Audit\MarkColour
            $t->string('outline');       // Enums\Audit\MarkOutline
            $t->jsonb('geometry');       // normalised 0..1 coords
            $t->string('stroke');        // Enums\Audit\MarkStroke
            $t->foreignUuid('line_id')->nullable()->constrained('item_lines')->nullOnDelete();
            $t->string('position');      // fractional index

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('created_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $t->timestampTz('client_created_at')->nullable();
            $t->timestampTz('client_updated_at')->nullable();

            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['photo_id', 'position']);
            $t->index(['version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marks');
        Schema::dropIfExists('photo_upload_sessions');

        Schema::table('item_lines', function (Blueprint $t) {
            $t->dropForeign(['photo_ref_id']);
        });

        Schema::dropIfExists('photos');
    }
};
