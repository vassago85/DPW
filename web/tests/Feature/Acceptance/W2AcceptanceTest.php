<?php

use App\Domain\Audit\AreaService;
use App\Domain\History\ChainVerifier;
use App\Models\AuditSection;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class);

it('seed produces 13 areas and about 60 items', function () {
    $this->seed(DemoSeeder::class);

    expect(DB::table('tenants')->count())->toBe(1);
    expect(DB::table('clients')->count())->toBe(1);
    expect(DB::table('sites')->count())->toBe(1);
    expect(DB::table('units')->count())->toBe(15);
    expect(DB::table('ratings')->count())->toBe(4);
    expect(DB::table('phrases')->count())->toBe(40);
    expect(DB::table('audits')->count())->toBe(1);
    expect(DB::table('audit_sections')->count())->toBe(1);
    expect(DB::table('areas')->whereNull('parent_id')->count())->toBe(13);
    expect(DB::table('areas')->whereNotNull('parent_id')->count())->toBe(13);
    expect(DB::table('items')->count())->toBeGreaterThanOrEqual(55)->toBeLessThanOrEqual(70);
});

it('dpw_app cannot UPDATE change_events', function () {
    $this->seed(DemoSeeder::class);
    $row = DB::table('change_events')->orderBy('seq')->first();
    expect($row)->not->toBeNull();

    expect(fn () => DB::statement("UPDATE change_events SET hash = 'tampered' WHERE id = ?", [$row->id]))
        ->toThrow(QueryException::class, 'permission denied for table change_events');
});

it('dpw_app cannot DELETE change_events', function () {
    $this->seed(DemoSeeder::class);
    $row = DB::table('change_events')->orderBy('seq')->first();
    expect($row)->not->toBeNull();

    expect(fn () => DB::statement('DELETE FROM change_events WHERE id = ?', [$row->id]))
        ->toThrow(QueryException::class, 'permission denied for table change_events');
});

it('dpw_app cannot TRUNCATE change_events', function () {
    $this->seed(DemoSeeder::class);

    expect(fn () => DB::statement('TRUNCATE change_events'))
        ->toThrow(QueryException::class, 'permission denied for table change_events');
});

it('sub-area under a sub-area is refused by both the service and the DB trigger', function () {
    $this->seed(DemoSeeder::class);

    $tenant = Tenant::query()->first();
    app(TenantContext::class)->set($tenant);

    $section = AuditSection::query()->first();
    $areaService = app(AreaService::class);

    $root = $areaService->create(section: $section, name: 'Root for acceptance');
    $sub = $areaService->create(section: $section, name: 'Sub for acceptance', parentId: $root->id);

    expect(fn () => $areaService->create(section: $section, name: 'Nested', parentId: $sub->id))
        ->toThrow(QueryException::class, 'sub-area under a sub-area');
});

it('the change_events chain is intact end to end', function () {
    $this->seed(DemoSeeder::class);

    $section = AuditSection::query()->first();

    $events = DB::table('change_events')
        ->where('audit_section_id', $section->id)
        ->orderBy('seq')
        ->get();

    expect($events->count())->toBeGreaterThan(50);

    $prev = null;
    foreach ($events as $event) {
        expect($event->prev_hash)->toBe($prev, "seq={$event->seq}: prev_hash drift");
        expect(strlen($event->hash))->toBe(64);
        $prev = $event->hash;
    }

    $verifier = app(ChainVerifier::class);
    expect($verifier->verifySection($section->id))->toBe([]);
});
