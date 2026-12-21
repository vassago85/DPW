<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * W4d: one queued Excel import of last year's section. The setup page
 * reads the latest row to show imported and rejected counts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_imports', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_section_id')->constrained()->cascadeOnDelete();
            $t->string('status');
            $t->string('spreadsheet_path');
            $t->string('photos_zip_path')->nullable();
            $t->unsignedInteger('imported_count')->default(0);
            $t->unsignedInteger('rejected_count')->default(0);
            $t->jsonb('rejected_rows')->default('[]');
            $t->text('error')->nullable();
            $t->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['audit_section_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('section_imports');
    }
};
