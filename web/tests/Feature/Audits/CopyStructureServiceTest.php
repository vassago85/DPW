<?php

use App\Domain\Audit\CopyStructureService;
use App\Domain\Audit\ItemLineService;
use App\Enums\Audit\AreaOrigin;
use App\Enums\Audit\ItemCarryStatus;
use App\Enums\Audit\ItemLineType;
use App\Enums\Audit\MarkColour;
use App\Enums\Audit\MarkOutline;
use App\Enums\Audit\MarkShape;
use App\Enums\Audit\MarkStroke;
use App\Enums\Audit\PhotoAssignment;
use App\Enums\Audit\PhotoKind;
use App\Enums\Audit\PhotoUploadStatus;
use App\Models\Area;
use App\Models\Item;
use App\Models\ItemLine;
use App\Models\Mark;
use App\Models\Photo;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\RefreshDpwDatabase;
use Tests\Support\MakesAuditSection;

uses(RefreshDpwDatabase::class, MakesAuditSection::class)->group('audits');

test('copying last year keeps numbers, source links and carried_unchecked items', function () {
    Storage::fake('s3-photos');

    $last = $this->makeAuditSection(year: 2025);
    $seeded = $this->seedSimpleStructure($last['section']);

    $line = app(ItemLineService::class)->create(
        item: $seeded['item'],
        type: ItemLineType::Defect,
        text: 'Corrosion on the column base.',
    );

    $jpeg = tinyJpeg();
    Storage::disk('s3-photos')->put('old/photo.jpg', $jpeg);

    $photo = Photo::query()->create([
        'tenant_id' => $last['tenant']->id,
        'item_id' => $seeded['item']->id,
        'audit_section_id' => $last['section']->id,
        'kind' => PhotoKind::Finding,
        'position' => 'U',
        'storage_key' => 'old/photo.jpg',
        'sha256' => hash('sha256', $jpeg),
        'width' => 1,
        'height' => 1,
        'mime' => 'image/jpeg',
        'bytes' => strlen($jpeg),
        'upload_status' => PhotoUploadStatus::Stored,
        'assignment' => PhotoAssignment::Assigned,
    ]);

    Mark::query()->create([
        'tenant_id' => $last['tenant']->id,
        'photo_id' => $photo->id,
        'shape' => MarkShape::Circle,
        'colour' => MarkColour::Red,
        'outline' => MarkOutline::White,
        'geometry' => ['cx' => 0.5, 'cy' => 0.5, 'r' => 0.1],
        'stroke' => MarkStroke::Normal,
        'line_id' => $line->id,
        'position' => 'U',
    ]);

    $next = $this->makeAuditSection(
        year: 2026,
        previous: $last['audit'],
        admin: $last['admin'],
        template: $last['template'],
    );

    $copied = app(CopyStructureService::class)->copy(
        target: $next['section'],
        userId: $next['admin']->id,
    );

    expect($copied->source_section_id)->toBe($last['section']->id);

    $area = Area::query()->where('audit_section_id', $next['section']->id)->whereNull('parent_id')->first();
    $sub = Area::query()->where('audit_section_id', $next['section']->id)->whereNotNull('parent_id')->first();
    $item = Item::query()->where('audit_section_id', $next['section']->id)->first();

    expect($area)->not->toBeNull()
        ->and($area?->name)->toBe('Mill base')
        ->and($area?->number)->toBe($seeded['area']->number)
        ->and($area?->source_area_id)->toBe($seeded['area']->id)
        ->and($area?->origin)->toBe(AreaOrigin::Carried);

    expect($sub?->source_area_id)->toBe($seeded['sub']->id)
        ->and($sub?->parent_id)->toBe($area?->id);

    expect($item?->source_item_id)->toBe($seeded['item']->id)
        ->and($item?->carry_status)->toBe(ItemCarryStatus::CarriedUnchecked)
        ->and($item?->structure_key)->toBe($seeded['item']->structure_key)
        ->and($item?->number)->toBe($seeded['item']->number);

    $copiedLine = ItemLine::query()->where('item_id', $item?->id)->first();
    expect($copiedLine?->text)->toBe('Corrosion on the column base.');

    $copiedPhoto = Photo::query()->where('item_id', $item?->id)->first();
    expect($copiedPhoto?->source_photo_id)->toBe($photo->id)
        ->and($copiedPhoto?->storage_key)->not->toBe('old/photo.jpg')
        ->and(Storage::disk('s3-photos')->exists($copiedPhoto?->storage_key ?? ''))->toBeTrue();

    $copiedMark = Mark::query()->where('photo_id', $copiedPhoto?->id)->first();
    expect($copiedMark?->line_id)->toBe($copiedLine?->id);
});

test('copying last year refuses a section that already has areas', function () {
    $last = $this->makeAuditSection(year: 2025);
    $this->seedSimpleStructure($last['section']);

    $next = $this->makeAuditSection(
        year: 2026,
        previous: $last['audit'],
        admin: $last['admin'],
        template: $last['template'],
    );
    $this->seedSimpleStructure($next['section']);

    expect(fn () => app(CopyStructureService::class)->copy(
        target: $next['section'],
        userId: $next['admin']->id,
    ))->toThrow(RuntimeException::class, 'already has areas');
});

function tinyJpeg(): string
{
    return (string) base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=', true);
}
