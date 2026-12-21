<?php

use App\Domain\Audits\AuditTeamService;
use App\Enums\Audit\AuditMemberRole;
use App\Models\AuditMember;
use App\Models\User;
use Tests\Concerns\RefreshDpwDatabase;
use Tests\Support\MakesAuditSection;

uses(RefreshDpwDatabase::class, MakesAuditSection::class)->group('audits');

test('the team table assigns a role and areas on the audit', function () {
    $fx = $this->makeAuditSection();
    $seeded = $this->seedSimpleStructure($fx['section']);
    $auditor = User::factory()->create(['tenant_id' => $fx['tenant']->id, 'name' => 'Auditor A']);

    $member = app(AuditTeamService::class)->assign(
        audit: $fx['audit'],
        userId: $auditor->id,
        role: AuditMemberRole::Auditor,
        areaIds: [$seeded['area']->id],
        actorId: $fx['admin']->id,
    );

    expect($member->role)->toBe(AuditMemberRole::Auditor)
        ->and($member->area_ids)->toBe([$seeded['area']->id]);

    app(AuditTeamService::class)->assign(
        audit: $fx['audit'],
        userId: $auditor->id,
        role: AuditMemberRole::Auditor,
        areaIds: null,
        actorId: $fx['admin']->id,
    );

    $fresh = AuditMember::query()->where('audit_id', $fx['audit']->id)->where('user_id', $auditor->id)->first();
    expect($fresh?->area_ids)->toBeNull();
});
