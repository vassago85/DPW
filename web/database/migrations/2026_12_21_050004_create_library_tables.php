<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 4: tenant-level reusable libraries.
 *
 * ratings are the AAA / A / B / OK traffic-light system (DOMAIN 3.3).
 * standards + standard_clauses live here too so an item_line's "refer to
 * IMPS 007 section 4.1" is always the same text.
 *
 * phrases carry {placeholder} tokens; phrase_placeholders defines the
 * dropdown options for each token (e.g. {severity} -> Low/Moderate/HIGH).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('code', 4);     // "AAA"
            $t->string('label');       // "Immediate action"
            $t->text('description');   // "VERY HIGH SAFETY RISK. TAKE IMMEDIATE ACTION."
            $t->string('colour', 7);   // "#C8102E"
            $t->smallInteger('severity_order'); // higher = worse
            $t->boolean('in_table_a')->default(true);
            $t->boolean('needs_photo')->default(false);
            $t->boolean('escalate')->default(false); // DOMAIN 9.3; X4
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['tenant_id', 'code']);
        });

        Schema::create('standards', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('code');        // "IMPS 007"
            $t->string('title');
            $t->foreignUuid('client_id')->nullable()->constrained()->nullOnDelete();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['tenant_id', 'code']);
        });

        Schema::create('standard_clauses', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('standard_id')->constrained()->cascadeOnDelete();
            $t->string('ref');          // "4.1.2"
            $t->text('text');
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['standard_id', 'ref']);
        });

        Schema::create('phrases', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('category');     // Enums\Library\PhraseCategory
            $t->text('text');           // may contain {placeholder} tokens
            $t->foreignUuid('standard_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('usage_count')->default(0);
            $t->boolean('active')->default(true);
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['tenant_id', 'category', 'active']);
        });

        Schema::create('phrase_placeholders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('key');          // "severity"
            $t->jsonb('options');       // ["Low","Moderate","HIGH","SEVERE"]
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['tenant_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phrase_placeholders');
        Schema::dropIfExists('phrases');
        Schema::dropIfExists('standard_clauses');
        Schema::dropIfExists('standards');
        Schema::dropIfExists('ratings');
    }
};
