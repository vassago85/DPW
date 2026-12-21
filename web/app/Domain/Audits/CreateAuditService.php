<?php

namespace App\Domain\Audits;

use App\Enums\Audit\AuditBillingStatus;
use App\Enums\Audit\AuditMemberRole;
use App\Enums\Audit\AuditSectionStatus;
use App\Enums\Audit\AuditStatus;
use App\Enums\Usage\UsageEventKind;
use App\Models\Audit;
use App\Models\AuditMember;
use App\Models\AuditSection;
use App\Models\UsageEvent;
use Illuminate\Support\Facades\DB;

/**
 * Creating an audit is more than one row: one audits row, one
 * audit_sections row per picked section template, one audit_members row
 * for the lead auditor, and a usage_events row with kind audit_created
 * (DOMAIN 3.7). All five writes live inside one database transaction so
 * a partial audit never ends up in the tenant's data.
 *
 * The usage event records the fact of creation. Billing lives outside
 * DPW; the README's open decisions say the actual "billable" moment is
 * first-section-published, which fires a separate audit_section_published
 * event in phase W5.
 */
final class CreateAuditService
{
    /**
     * @param  array<int, string>  $sectionTemplateIds
     */
    public function create(
        string $tenantId,
        string $clientId,
        string $siteId,
        int $year,
        string $name,
        array $sectionTemplateIds,
        ?string $leadUserId,
        ?string $previousAuditId,
        ?string $userId,
    ): Audit {
        return DB::transaction(function () use (
            $tenantId,
            $clientId,
            $siteId,
            $year,
            $name,
            $sectionTemplateIds,
            $leadUserId,
            $previousAuditId,
            $userId,
        ): Audit {
            $audit = new Audit;
            $audit->tenant_id = $tenantId;
            $audit->client_id = $clientId;
            $audit->site_id = $siteId;
            $audit->year = $year;
            $audit->name = $name;
            $audit->status = AuditStatus::Planning;
            $audit->billing_status = AuditBillingStatus::Billable;
            $audit->previous_audit_id = $previousAuditId;
            $audit->save();

            foreach ($sectionTemplateIds as $templateId) {
                $section = new AuditSection;
                $section->tenant_id = $tenantId;
                $section->audit_id = $audit->id;
                $section->section_template_id = $templateId;
                $section->lead_user_id = $leadUserId;
                $section->status = AuditSectionStatus::Draft;
                $section->current_revision = 0;
                $section->source_section_id = null; // Copy-from-last-year sets this.
                $section->save();
            }

            if ($leadUserId !== null) {
                $member = new AuditMember;
                $member->tenant_id = $tenantId;
                $member->audit_id = $audit->id;
                $member->user_id = $leadUserId;
                $member->role = AuditMemberRole::LeadAuditor;
                $member->area_ids = null; // null means every area.
                $member->save();
            }

            UsageEvent::query()->create([
                'tenant_id' => $tenantId,
                'audit_id' => $audit->id,
                'kind' => UsageEventKind::AuditCreated,
                'user_id' => $userId,
            ]);

            return $audit->refresh();
        });
    }
}
