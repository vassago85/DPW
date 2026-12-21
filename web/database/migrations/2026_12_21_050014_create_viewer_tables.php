<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 14: mine engineer viewers (DOMAIN 3.4). Viewers never touch
 * the staff panel and use a separate guard (W3 sets it up).
 *
 * A grant is either pinned to one audit_section (scope=section) or to a
 * site for every future published section (scope=published_only).
 *
 * viewer_login_codes carries one-time codes emailed to the viewer; we
 * store a hash, not the code itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viewers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('client_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email');
            $t->string('company')->nullable();
            $t->timestampTz('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['tenant_id', 'email']);
        });

        Schema::create('viewer_grants', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $t->string('scope');             // Enums\Access\ViewerGrantScope
            $t->foreignUuid('audit_section_id')->nullable()->constrained('audit_sections')->cascadeOnDelete();
            $t->foreignUuid('site_id')->nullable()->constrained('sites')->cascadeOnDelete();
            $t->boolean('allow_pdf')->default(true);
            $t->boolean('allow_word')->default(false);
            $t->timestampTz('expires_at')->nullable();
            $t->timestampTz('revoked_at')->nullable();
            $t->foreignUuid('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['viewer_id', 'scope']);
            $t->index(['site_id']);
        });

        Schema::create('viewer_login_codes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $t->string('code_hash', 64);
            $t->timestampTz('expires_at');
            $t->timestampTz('used_at')->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestampsTz();
            $t->index(['viewer_id', 'used_at']);
        });

        Schema::create('view_events', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('viewer_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('report_version_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignUuid('item_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');            // Enums\Access\ViewEventAction
            $t->string('ip', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->timestampTz('at')->useCurrent();
            $t->index(['viewer_id', 'at']);
            $t->index(['audit_section_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('view_events');
        Schema::dropIfExists('viewer_login_codes');
        Schema::dropIfExists('viewer_grants');
        Schema::dropIfExists('viewers');
    }
};
