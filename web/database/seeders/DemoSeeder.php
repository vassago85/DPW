<?php

namespace Database\Seeders;

use App\Domain\Audit\AreaService;
use App\Domain\Audit\FractionalIndex;
use App\Domain\Audit\ItemService;
use App\Enums\Audit\AuditSectionStatus;
use App\Enums\Audit\AuditStatus;
use App\Enums\People\TenantRole;
use App\Models\AuditSection;
use App\Models\Rating;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * DemoSeeder for local development and the Pest acceptance suite.
 *
 * Builds Blue Consult's starter data: one tenant, one admin, one site,
 * Section C, 15 units, 13 areas with a sub area each, ~60 items, ~40 phrases, the full
 * AAA / A / B / OK rating set.
 *
 * Writes directly through the Syncable models (so `version` lands) and
 * through the AuditService / ItemService for the audit data so that
 * change_events are written honestly from the start. A seeder run
 * therefore behaves like a sequence of real user actions.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $tenant = Tenant::query()->create([
                'name' => 'Blue Consult',
                'slug' => 'blue-consult',
                'settings' => [],
            ]);

            app(TenantContext::class)->set($tenant);

            $admin = User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Daniel Barnard',
                'email' => 'admin@blueconsult.test',
                'email_verified_at' => now(),
                'password' => Hash::make('dpw-pilot-2026'),
                'tenant_role' => TenantRole::TenantAdmin,
                'is_platform_admin' => false,
                'failed_logins' => 0,
            ]);

            foreach ([
                ['Auditor A', 'auditor.a@blueconsult.test'],
                ['Reviewer A', 'reviewer.a@blueconsult.test'],
                ['Approver A', 'approver.a@blueconsult.test'],
            ] as [$name, $email]) {
                User::query()->create([
                    'tenant_id' => $tenant->id,
                    'name' => $name,
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Hash::make('dpw-pilot-2026'),
                    'tenant_role' => TenantRole::Staff,
                    'is_platform_admin' => false,
                    'failed_logins' => 0,
                ]);
            }

            $ratings = $this->seedRatings($tenant->id);
            $this->seedPhrases($tenant->id);

            $clientId = (string) Str::uuid();
            $siteId = (string) Str::uuid();
            $sectionTemplateId = (string) Str::uuid();
            $auditId = (string) Str::uuid();
            $sectionId = (string) Str::uuid();

            DB::table('clients')->insert([
                'id' => $clientId,
                'tenant_id' => $tenant->id,
                'name' => 'Example Plant Ltd',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('sites')->insert([
                'id' => $siteId,
                'tenant_id' => $tenant->id,
                'client_id' => $clientId,
                'name' => 'Main refinery',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('section_templates')->insert([
                'id' => $sectionTemplateId,
                'tenant_id' => $tenant->id,
                'site_id' => $siteId,
                'code' => 'C',
                'name' => 'Milling Merensky',
                'unit_label_singular' => 'mill',
                'unit_label_plural' => 'mills',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 15 mills
            $position = null;
            for ($i = 1; $i <= 15; $i++) {
                $position = FractionalIndex::between($position, null);
                DB::table('units')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenant->id,
                    'section_template_id' => $sectionTemplateId,
                    'number' => $i,
                    'label' => 'Mill '.$i,
                    'position' => $position,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('audits')->insert([
                'id' => $auditId,
                'tenant_id' => $tenant->id,
                'client_id' => $clientId,
                'site_id' => $siteId,
                'name' => 'Example Plant 2026 annual',
                'year' => 2026,
                'status' => AuditStatus::OnSite->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('audit_sections')->insert([
                'id' => $sectionId,
                'tenant_id' => $tenant->id,
                'audit_id' => $auditId,
                'section_template_id' => $sectionTemplateId,
                'lead_user_id' => $admin->id,
                'status' => AuditSectionStatus::Draft->value,
                'current_revision' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Add the admin as the lead auditor
            DB::table('audit_members')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenant->id,
                'audit_id' => $auditId,
                'user_id' => $admin->id,
                'role' => 'lead_auditor',
                'area_ids' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Go through the domain services for areas + items so each
            // write produces a change_event, exactly like a real user
            // session.
            $section = AuditSection::query()->findOrFail($sectionId);
            $areaService = app(AreaService::class);
            $itemService = app(ItemService::class);

            $areaNames = [
                'Boiler house', 'Raw material store', 'Mill house', 'Process plant',
                'Warehouse A', 'Warehouse B', 'Workshop', 'Laboratory',
                'Admin block', 'Guardhouse', 'Weighbridge', 'Water treatment',
                'Effluent dam',
            ];
            $itemsPerArea = [6, 5, 10, 7, 5, 4, 5, 4, 3, 3, 3, 3, 4]; // 62 items

            foreach ($areaNames as $i => $areaName) {
                $area = $areaService->create(section: $section, name: $areaName);
                $sub = $areaService->create(section: $section, name: $areaName, parentId: $area->id);
                for ($k = 0; $k < $itemsPerArea[$i]; $k++) {
                    $item = $itemService->create(area: $sub);

                    // Randomly rate ~40% of items
                    $pick = $k % 5;
                    if ($pick === 0) {
                        $itemService->rate(item: $item, rating: $ratings['AAA']);
                    } elseif ($pick === 1) {
                        $itemService->rate(item: $item, rating: $ratings['A']);
                    }
                }
            }
        });
    }

    /**
     * @return array<string, Rating>
     */
    private function seedRatings(string $tenantId): array
    {
        $set = [
            'AAA' => [
                'label' => 'Immediate action',
                'description' => 'Very high safety risk. Take immediate action.',
                'colour' => '#C8102E', 'severity_order' => 100, 'escalate' => true,
            ],
            'A' => [
                'label' => 'Short-term action',
                'description' => 'High safety risk. Attend to within the next scheduled shutdown.',
                'colour' => '#FF7A00', 'severity_order' => 75, 'escalate' => true,
            ],
            'B' => [
                'label' => 'Medium-term action',
                'description' => 'Moderate risk. Monitor and attend to before next audit.',
                'colour' => '#F2A900', 'severity_order' => 50, 'escalate' => false,
            ],
            'OK' => [
                'label' => 'Observation',
                'description' => 'In acceptable condition. No action required.',
                'colour' => '#2E7D32', 'severity_order' => 10, 'escalate' => false,
            ],
        ];

        $out = [];
        foreach ($set as $code => $r) {
            $out[$code] = Rating::query()->create([
                'tenant_id' => $tenantId,
                'code' => $code,
                'label' => $r['label'],
                'description' => $r['description'],
                'colour' => $r['colour'],
                'severity_order' => $r['severity_order'],
                'in_table_a' => true,
                'needs_photo' => $code !== 'OK',
                'escalate' => $r['escalate'],
            ]);
        }

        return $out;
    }

    private function seedPhrases(string $tenantId): void
    {
        $categories = ['defect', 'action', 'recommendation', 'risk', 'standard'];
        $samples = [
            'Surface corrosion observed on {component}.',
            'Loose fastenings at {location}.',
            'Clean and recoat {component} within {timeframe}.',
            'Replace worn liner on {component}.',
            'Install additional lighting at {location}.',
            'Risk of entanglement if left unguarded.',
            'Refer to IMPS 007 section {clause}.',
            'Missing guard on rotating equipment.',
            'Oil leak at {component}.',
        ];

        // ~40 phrases: cycle the samples and categories
        for ($i = 0; $i < 40; $i++) {
            DB::table('phrases')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'category' => $categories[$i % count($categories)],
                'text' => $samples[$i % count($samples)],
                'usage_count' => 0,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
