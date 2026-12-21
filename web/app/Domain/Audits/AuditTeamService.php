<?php

namespace App\Domain\Audits;

use App\Enums\Audit\AuditMemberRole;
use App\Models\Audit;
use App\Models\AuditMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Assign people, roles and areas on one audit (W4 team table).
 * area_ids null means every area. Roles are per audit (DOMAIN 4).
 */
final class AuditTeamService
{
    /**
     * @param  array<int, string>|null  $areaIds
     */
    public function assign(
        Audit $audit,
        string $userId,
        AuditMemberRole $role,
        ?array $areaIds,
        ?string $actorId = null,
    ): AuditMember {
        return DB::transaction(function () use ($audit, $userId, $role, $areaIds) {
            $user = User::query()->find($userId);
            if ($user === null || $user->tenant_id !== $audit->tenant_id) {
                throw new RuntimeException('That person is not in this tenant.');
            }

            $member = AuditMember::query()
                ->where('audit_id', $audit->id)
                ->where('user_id', $userId)
                ->where('role', $role)
                ->first();

            if ($member === null) {
                $member = new AuditMember;
                $member->tenant_id = $audit->tenant_id;
                $member->audit_id = $audit->id;
                $member->user_id = $userId;
                $member->role = $role;
            }

            $member->area_ids = $areaIds;
            $member->save();

            return $member->refresh();
        });
    }

    public function remove(Audit $audit, string $memberId): void
    {
        $member = AuditMember::query()
            ->where('audit_id', $audit->id)
            ->whereKey($memberId)
            ->first();

        if ($member === null) {
            return;
        }

        if ($member->role === AuditMemberRole::LeadAuditor) {
            $leadCount = AuditMember::query()
                ->where('audit_id', $audit->id)
                ->where('role', AuditMemberRole::LeadAuditor)
                ->count();
            if ($leadCount <= 1) {
                throw new RuntimeException('The audit needs a lead auditor.');
            }
        }

        $member->delete();
    }
}
