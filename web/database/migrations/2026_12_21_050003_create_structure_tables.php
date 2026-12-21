<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 3: the structure a tenant audits against — clients, their
 * sites, the section templates per site (one per report section, e.g.
 * "C" for Milling) and the units inside each template (e.g. Mill 1..15
 * for Section C in the sample report).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('logo_path')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['tenant_id', 'name']);
        });

        Schema::create('sites', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('client_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->decimal('gps_lat', 9, 6)->nullable();
            $t->decimal('gps_lng', 9, 6)->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['tenant_id', 'client_id']);
        });

        Schema::create('section_templates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('site_id')->constrained()->cascadeOnDelete();
            $t->string('code', 10);          // "C"
            $t->string('name');              // "Milling Merensky, Mills 1 to 15"
            $t->string('unit_label_singular'); // "MILL"
            $t->string('unit_label_plural');   // "MILLS"
            $t->jsonb('cross_refs')->default('[]'); // e.g. ["SECTION P: CRAWL BEAMS"]
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['site_id', 'code']);
        });

        Schema::create('units', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('section_template_id')->constrained()->cascadeOnDelete();
            $t->smallInteger('number');      // 1..15
            $t->string('label');             // "Mill 1"
            $t->string('position');          // fractional index
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['section_template_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
        Schema::dropIfExists('section_templates');
        Schema::dropIfExists('sites');
        Schema::dropIfExists('clients');
    }
};
