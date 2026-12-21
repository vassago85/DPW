<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 16: usage events and nightly storage snapshots (DOMAIN 3.7).
 * No prices here — this feeds the platform-admin usage view only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_events', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_id')->constrained()->cascadeOnDelete();
            $t->string('kind');          // Enums\Usage\UsageEventKind
            $t->timestampTz('at')->useCurrent();
            $t->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->index(['tenant_id', 'at']);
            $t->index(['audit_id', 'kind']);
        });

        Schema::create('storage_snapshots', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('audit_id')->nullable()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('bytes_photos')->default(0);
            $t->unsignedBigInteger('bytes_reports')->default(0);
            $t->timestampTz('at')->useCurrent();
            $t->index(['tenant_id', 'at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_snapshots');
        Schema::dropIfExists('usage_events');
    }
};
