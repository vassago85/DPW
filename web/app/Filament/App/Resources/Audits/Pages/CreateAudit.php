<?php

namespace App\Filament\App\Resources\Audits\Pages;

use App\Domain\Audits\CreateAuditService;
use App\Filament\App\Resources\Audits\AuditResource;
use App\Models\Audit;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAudit extends CreateRecord
{
    protected static string $resource = AuditResource::class;

    /**
     * Pull the section-template ids and lead-user id out before the
     * parent persists the audit row, then hand everything to the
     * domain service which creates the audit, its sections and the
     * lead-auditor audit_members row inside one transaction, and
     * records the usage_event.
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var array<int, string> $sectionTemplateIds */
        $sectionTemplateIds = $data['section_template_ids'] ?? [];
        $leadUserId = $data['lead_user_id'] ?? null;

        unset($data['section_template_ids'], $data['lead_user_id']);

        /** @var User $user */
        $user = auth()->user();

        /** @var CreateAuditService $service */
        $service = app(CreateAuditService::class);

        return $service->create(
            tenantId: $user->tenant_id,
            clientId: $data['client_id'],
            siteId: $data['site_id'],
            year: (int) $data['year'],
            name: $data['name'],
            sectionTemplateIds: $sectionTemplateIds,
            leadUserId: $leadUserId,
            previousAuditId: $data['previous_audit_id'] ?? null,
            userId: $user->id,
        );
    }

    protected function getRedirectUrl(): string
    {
        /** @var Audit $record */
        $record = $this->record;

        $section = $record->sections()->orderBy('created_at')->first();
        if ($section === null) {
            return AuditResource::getUrl('edit', ['record' => $record]);
        }

        return AuditResource::getUrl('setup', ['record' => $record, 'section' => $section->id]);
    }
}
