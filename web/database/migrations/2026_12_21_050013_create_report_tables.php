<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 13: report versions (the frozen snapshot that becomes the PDF
 * and Word files) and report builds (one Horizon job per build request).
 *
 * Once a row is 'published' the snapshot JSON and both storage keys are
 * immutable; a correction opens a new revision row with a reason and
 * marks the older row 'superseded' (DOMAIN 3.5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_versions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('revision');
            $t->string('status');            // Enums\Publishing\ReportVersionStatus
            $t->text('reason')->nullable();  // required for revision > 0
            $t->jsonb('snapshot');           // the whole report object
            $t->string('pdf_storage_key')->nullable();
            $t->string('pdf_sha256', 64)->nullable();
            $t->string('docx_storage_key')->nullable();
            $t->string('docx_sha256', 64)->nullable();
            $t->unsignedInteger('page_count')->nullable();
            $t->unsignedInteger('photo_count')->nullable();
            $t->foreignUuid('approver_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('approver_name')->nullable();
            $t->string('approver_registration_number')->nullable();
            $t->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('published_at')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['audit_section_id', 'revision']);
            $t->index(['audit_section_id', 'status']);
        });

        Schema::create('report_builds', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->string('kind');              // Enums\Publishing\ReportBuildKind
            $t->string('status');            // Enums\Publishing\ReportBuildStatus
            $t->string('storage_key')->nullable();
            $t->text('error')->nullable();
            $t->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->jsonb('timings')->nullable(); // {queued_at, started_at, ended_at}
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['audit_section_id', 'kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_builds');
        Schema::dropIfExists('report_versions');
    }
};
