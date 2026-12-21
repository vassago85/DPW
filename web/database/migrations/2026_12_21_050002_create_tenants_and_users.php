<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2 step 2: tenants (owners of everything), users (with Filament MFA
 * columns), password reset, sessions.
 *
 * tenant_id is nullable on users because platform admins have no tenant.
 * mfa_* columns match Filament 5's app-authenticator and recovery codes
 * shape so the W3 security step can enable MFA without another migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('logo_path')->nullable();
            $t->string('primary_colour', 7)->nullable(); // "#0B2545"
            $t->jsonb('settings')->default('{}');
            $t->timestampsTz();
            $t->softDeletesTz();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $t->string('name');
            $t->string('email');
            $t->timestampTz('email_verified_at')->nullable();
            $t->string('password');

            // Role flags (DOMAIN 3.4 and 4). Per-audit roles live on
            // audit_members, not here.
            $t->boolean('is_platform_admin')->default(false);
            $t->string('tenant_role')->nullable(); // Enums\People\TenantRole

            // Approver's registration number appears on the published
            // report (DOMAIN 3.5).
            $t->string('registration_number')->nullable();

            // Filament 5 MFA (app authenticator + recovery codes).
            $t->text('mfa_app_authentication_secret')->nullable();
            $t->jsonb('mfa_recovery_codes')->nullable();

            // Rate-limit / lockout (DOMAIN 3.4; enforced in W3).
            $t->unsignedSmallInteger('failed_logins')->default(0);
            $t->timestampTz('locked_until')->nullable();

            $t->rememberToken();
            $t->timestampsTz();
            $t->softDeletesTz();

            // Email is unique per tenant; platform admins (tenant_id is
            // null) share a global namespace.
            $t->unique(['tenant_id', 'email']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestampTz('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignUuid('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('tenants');
    }
};
