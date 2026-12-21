<?php

namespace App\Jobs;

use App\Domain\Audit\ImportSectionService;
use App\Models\AuditSection;
use App\Models\SectionImport;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportAuditSectionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $importId) {}

    public function handle(ImportSectionService $importer, TenantContext $tenants): void
    {
        $import = SectionImport::query()->withoutGlobalScopes()->find($this->importId);
        if ($import === null) {
            return;
        }

        $tenant = Tenant::query()->find($import->tenant_id);
        $tenants->set($tenant);

        $import->status = 'running';
        $import->save();

        try {
            $section = AuditSection::query()->findOrFail($import->audit_section_id);
            $spreadsheet = Storage::disk('local')->path($import->spreadsheet_path);
            $zip = $import->photos_zip_path !== null
                ? Storage::disk('local')->path($import->photos_zip_path)
                : null;

            $result = $importer->import(
                section: $section,
                spreadsheetPath: $spreadsheet,
                photosZipPath: $zip,
                userId: $import->requested_by,
            );

            $import->status = 'done';
            $import->imported_count = $result['imported'];
            $import->rejected_count = count($result['rejected']);
            $import->rejected_rows = $result['rejected'];
            $import->error = null;
            $import->save();
        } catch (Throwable $e) {
            $import->status = 'failed';
            $import->error = $e->getMessage();
            $import->save();

            throw $e;
        }
    }
}
