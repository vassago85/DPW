<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 6: audits, their sections (one per report section — C, D, ...)
 * and the people assigned to each audit with their role.
 *
 * previous_audit_id lets the Copy-from-last-year service (phase W4) walk
 * backwards; source_section_id lets each section's import keep links on
 * the area/item rows without a duplicate per-section audit pointer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('client_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('site_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->smallInteger('year');
            $t->string('status');            // Enums\Audit\AuditStatus
            $t->uuid('previous_audit_id')->nullable(); // self-FK added after create
            $t->string('billing_status')->default('billable'); // Enums\Audit\AuditBillingStatus
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['tenant_id', 'status']);
            $t->index(['site_id', 'year']);
        });

        Schema::create('audit_sections', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('section_template_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('lead_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status');            // Enums\Audit\AuditSectionStatus
            $t->unsignedSmallInteger('current_revision')->default(0);
            $t->uuid('source_section_id')->nullable(); // self-FK added after create
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['audit_id', 'section_template_id']);
        });

        // Self-references after both tables exist.
        Schema::table('audits', function (Blueprint $t) {
            $t->foreign('previous_audit_id')->references('id')->on('audits')->nullOnDelete();
        });
        Schema::table('audit_sections', function (Blueprint $t) {
            $t->foreign('source_section_id')->references('id')->on('audit_sections')->nullOnDelete();
        });

        Schema::create('audit_members', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->string('role');              // Enums\Audit\AuditMemberRole
            // Assigned-areas list is per-audit-section in practice, but
            // DOMAIN 3.2 says a member is per-audit. If null the member
            // can see every area; if set the scope-check in policies
            // emits a warning not a block (DOMAIN 4).
            $t->jsonb('area_ids')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['audit_id', 'user_id', 'role']);
            $t->index(['user_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_members');
        Schema::dropIfExists('audit_sections');
        Schema::dropIfExists('audits');
    }
};
