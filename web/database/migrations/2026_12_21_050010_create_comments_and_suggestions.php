<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 10: review-side discussion and suggestions.
 *
 * Both are web-only (DOMAIN 3.2) and never printed. Suggestions target
 * one field with a field-path string so the Review UI (W7) can offer
 * "apply" without a bespoke writer per field.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('item_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->timestampTz('resolved_at')->nullable();
            $t->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['item_id', 'resolved_at']);
            $t->index(['version']);
        });

        Schema::create('suggestions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('item_id')->constrained()->cascadeOnDelete();
            $t->string('target');     // e.g. item_lines.{uuid}.text
            $t->jsonb('proposed_value');
            $t->string('status')->default('open'); // Enums\Audit\SuggestionStatus
            $t->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('decided_at')->nullable();

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['item_id', 'status']);
            $t->index(['version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suggestions');
        Schema::dropIfExists('comments');
    }
};
