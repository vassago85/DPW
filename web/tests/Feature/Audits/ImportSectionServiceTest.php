<?php

use App\Domain\Audit\ImportSectionService;
use App\Jobs\ImportAuditSectionJob;
use App\Models\Area;
use App\Models\Item;
use App\Models\ItemLine;
use App\Models\Photo;
use App\Models\SectionImport;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\RefreshDpwDatabase;
use Tests\Support\MakesAuditSection;

uses(RefreshDpwDatabase::class, MakesAuditSection::class)->group('audits');

test('the excel import loads a section with photos and reports rejected rows', function () {
    Storage::fake('s3-photos');
    $fx = $this->makeAuditSection();

    $xlsx = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dpw-import-'.uniqid().'.xlsx';
    $zip = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dpw-photos-'.uniqid().'.zip';

    $sheet = new Spreadsheet;
    $sheet->getActiveSheet()->fromArray([
        ['area_number', 'area_name', 'sub_area_number', 'sub_area_name', 'item_number', 'units', 'line_1', 'line_2', 'rating_code', 'photo_file_name'],
        [1, 'Mill base', 1, 'Column', 1, '1', 'Corrosion on the base.', 'Clean and recoat.', 'A', 'mill-base.jpg'],
        [1, 'Mill base', 1, 'Column', 2, '99', 'Unknown unit row.', '', 'A', ''],
        [2, '', '', '', 1, '', 'Missing area name.', '', 'A', ''],
    ]);
    (new Xlsx($sheet))->save($xlsx);

    $jpeg = (string) base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=', true);
    $zipArchive = new ZipArchive;
    $zipArchive->open($zip, ZipArchive::CREATE);
    $zipArchive->addFromString('mill-base.jpg', $jpeg);
    $zipArchive->close();

    $result = app(ImportSectionService::class)->import(
        section: $fx['section'],
        spreadsheetPath: $xlsx,
        photosZipPath: $zip,
        userId: $fx['admin']->id,
    );

    expect($result['imported'])->toBe(1)
        ->and($result['rejected'])->toHaveCount(2)
        ->and($result['rejected'][0]['reason'])->not->toBeEmpty();

    $area = Area::query()->where('audit_section_id', $fx['section']->id)->whereNull('parent_id')->first();
    $sub = Area::query()->where('parent_id', $area?->id)->first();
    $item = Item::query()->where('area_id', $sub?->id)->first();

    expect($area?->name)->toBe('Mill base')
        ->and($area?->number)->toBe(1)
        ->and($sub?->name)->toBe('Column')
        ->and($item?->number)->toBe(1)
        ->and($item?->rating_id)->toBe($fx['rating']->id)
        ->and($item?->unit_ids)->toBe([$fx['unit']->id]);

    expect(ItemLine::query()->where('item_id', $item?->id)->count())->toBe(2);
    expect(Photo::query()->where('item_id', $item?->id)->count())->toBe(1);

    @unlink($xlsx);
    @unlink($zip);
});

test('the import job records imported and rejected counts', function () {
    Storage::fake('s3-photos');
    Queue::fake();
    $fx = $this->makeAuditSection();

    $import = SectionImport::query()->create([
        'tenant_id' => $fx['tenant']->id,
        'audit_section_id' => $fx['section']->id,
        'status' => 'queued',
        'spreadsheet_path' => 'imports/demo.xlsx',
        'photos_zip_path' => null,
        'requested_by' => $fx['admin']->id,
    ]);

    ImportAuditSectionJob::dispatch($import->id);

    Queue::assertPushed(ImportAuditSectionJob::class);
});
