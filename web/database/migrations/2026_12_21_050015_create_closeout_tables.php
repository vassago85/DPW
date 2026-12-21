<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 15: close-out (DOMAIN 3.6). All of these tables sync to the
 * phone so an inspector can accept / not-accept work on site offline.
 *
 * notification_logs stores every Mailgun send; subsequent webhook events
 * (delivered, failed, bounced) update the status column (W9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subcontractors', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('client_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('contact_name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['tenant_id', 'name']);
        });

        Schema::create('site_contacts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('client_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('site_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email');
            $t->string('role');          // Enums\People\SiteContactRole
            $t->boolean('notify')->default(true);
            $t->boolean('notify_escalations')->default(false); // DOMAIN 9.3; X4
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['site_id', 'role']);
        });

        Schema::create('remediations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('item_id')->constrained()->cascadeOnDelete(); // published item
            $t->foreignUuid('report_version_id')->constrained()->cascadeOnDelete();
            $t->string('fix_type');      // Enums\Closeout\RemediationFixType
            $t->text('fix_text');
            $t->date('due_date')->nullable();
            $t->string('status')->default('open'); // Enums\Closeout\RemediationStatus
            $t->foreignUuid('subcontractor_id')->nullable()->constrained('subcontractors')->nullOnDelete();
            $t->unsignedSmallInteger('current_round')->default(0);

            $t->bigInteger('version');
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['tenant_id', 'status']);
            $t->index(['item_id']);
            $t->index(['version']);
        });

        Schema::create('remediation_rounds', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('remediation_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('round');
            $t->timestampTz('assigned_at')->nullable();
            $t->date('completed_on')->nullable();
            $t->string('completed_by_name')->nullable();
            $t->text('note')->nullable();
            $t->foreignUuid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unique(['remediation_id', 'round']);
        });

        Schema::create('remediation_photos', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('remediation_round_id')->constrained()->cascadeOnDelete();
            $t->string('storage_key');
            $t->string('sha256', 64);
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->timestampTz('taken_at')->nullable();
            $t->string('caption')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['remediation_round_id']);
        });

        Schema::create('inspections', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('remediation_round_id')->constrained()->cascadeOnDelete();
            $t->string('result');        // Enums\Closeout\InspectionResult
            $t->text('note')->nullable();
            $t->foreignUuid('inspector_user_id')->constrained('users')->cascadeOnDelete();
            $t->timestampTz('inspected_at')->useCurrent();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['remediation_round_id']);
        });

        Schema::create('sign_offs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('remediation_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('signed_by_user_id')->constrained('users')->cascadeOnDelete();
            $t->timestampTz('signed_at')->useCurrent();
            $t->text('note')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
        });

        Schema::create('notification_logs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('remediation_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel');       // Enums\Closeout\NotificationChannel
            $t->string('to_email');
            $t->string('template');
            $t->string('subject');
            $t->string('provider_message_id')->nullable();
            $t->string('status');        // Enums\Closeout\NotificationStatus
            $t->jsonb('payload_summary');
            $t->timestampTz('at')->useCurrent();
            $t->index(['tenant_id', 'status']);
            $t->index(['remediation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('sign_offs');
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('remediation_photos');
        Schema::dropIfExists('remediation_rounds');
        Schema::dropIfExists('remediations');
        Schema::dropIfExists('site_contacts');
        Schema::dropIfExists('subcontractors');
    }
};
