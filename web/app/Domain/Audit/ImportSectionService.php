<?php

namespace App\Domain\Audit;

use App\Domain\History\ChangeLogger;
use App\Enums\Audit\AreaOrigin;
use App\Enums\Audit\ItemLineType;
use App\Enums\Audit\PhotoAssignment;
use App\Enums\Audit\PhotoKind;
use App\Enums\Audit\PhotoUploadStatus;
use App\Enums\History\ChangeEventAction;
use App\Enums\History\ChangeEventSource;
use App\Models\Area;
use App\Models\AuditSection;
use App\Models\Item;
use App\Models\Photo;
use App\Models\Rating;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use ZipArchive;

/**
 * Import a previous report from the W4 Excel template, plus photos from
 * a zip matched by file name. Rejected rows keep a reason so the office
 * can fix the sheet and run it again.
 */
final class ImportSectionService
{
    public function __construct(
        private readonly AreaService $areas,
        private readonly ItemService $items,
        private readonly ItemLineService $lines,
        private readonly PhotoFileStore $files,
        private readonly ChangeLogger $changes,
    ) {}

    /**
     * @return array{imported: int, rejected: array<int, array{row: int, reason: string}>}
     */
    public function import(
        AuditSection $section,
        string $spreadsheetPath,
        ?string $photosZipPath,
        ?string $userId = null,
    ): array {
        $rows = $this->readRows($spreadsheetPath);
        $photos = $this->indexZip($photosZipPath);
        $units = Unit::query()
            ->where('section_template_id', $section->section_template_id)
            ->get()
            ->keyBy(fn (Unit $unit) => (string) $unit->number);
        $ratings = Rating::query()->get()->keyBy(fn (Rating $rating) => strtoupper($rating->code));

        $imported = 0;
        $rejected = [];

        foreach ($rows as $index => $row) {
            $excelRow = $index + 2;
            try {
                DB::transaction(function () use ($section, $row, $photos, $units, $ratings, $userId) {
                    $this->importRow($section, $row, $photos, $units, $ratings, $userId);
                });
                $imported++;
            } catch (\Throwable $e) {
                $rejected[] = [
                    'row' => $excelRow,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'imported' => $imported,
            'rejected' => $rejected,
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readRows(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if ($sheet === []) {
            throw new RuntimeException('The spreadsheet is empty.');
        }

        $headerRow = array_shift($sheet);
        $header = array_map(fn ($value) => $this->normaliseHeader((string) $value), $headerRow);
        $rows = [];
        foreach ($sheet as $raw) {
            if ($this->rowIsEmpty($raw)) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $key) {
                if ($key === '') {
                    continue;
                }
                $row[$key] = trim((string) ($raw[$i] ?? ''));
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private function normaliseHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = str_replace([' ', '-'], '_', $header);

        return $header;
    }

    /**
     * @param  array<int, mixed>  $raw
     */
    private function rowIsEmpty(array $raw): bool
    {
        foreach ($raw as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string> file name => bytes
     */
    private function indexZip(?string $path): array
    {
        if ($path === null || $path === '' || ! is_file($path)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The photos zip could not be opened.');
        }

        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_ends_with($name, '/')) {
                continue;
            }
            $base = basename($name);
            $bytes = $zip->getFromIndex($i);
            if (is_string($bytes)) {
                $files[$base] = $bytes;
            }
        }
        $zip->close();

        return $files;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, string>  $photos
     * @param  Collection<string, Unit>  $units
     * @param  Collection<string, Rating>  $ratings
     */
    private function importRow(
        AuditSection $section,
        array $row,
        array $photos,
        $units,
        $ratings,
        ?string $userId,
    ): void {
        $areaNumber = (int) ($row['area_number'] ?? 0);
        $areaName = $row['area_name'] ?? '';
        if ($areaNumber < 1 || $areaName === '') {
            throw new RuntimeException('Area number and area name are required.');
        }

        $area = $this->findOrCreateArea($section, null, $areaNumber, $areaName, $userId);

        $parent = $area;
        $subNumber = trim($row['sub_area_number'] ?? '');
        $subName = trim($row['sub_area_name'] ?? '');
        if ($subNumber !== '' || $subName !== '') {
            if ($subNumber === '' || $subName === '') {
                throw new RuntimeException('Sub area number and name must both be filled, or both left empty.');
            }
            $parent = $this->findOrCreateArea($section, $area->id, (int) $subNumber, $subName, $userId);
        }

        $itemNumber = (int) ($row['item_number'] ?? 0);
        if ($itemNumber < 1) {
            throw new RuntimeException('Item number is required.');
        }

        $unitIds = $this->resolveUnits($row['units'] ?? '', $units);

        $ratingId = null;
        $ratingCode = strtoupper(trim($row['rating_code'] ?? ''));
        if ($ratingCode !== '') {
            $rating = $ratings->get($ratingCode);
            if ($rating === null) {
                throw new RuntimeException("Unknown rating code {$ratingCode}.");
            }
            $ratingId = $rating->id;
        }

        $item = $this->items->create(
            area: $parent,
            unitIds: $unitIds,
            source: ChangeEventSource::Import,
            userId: $userId,
            number: $itemNumber,
            ratingId: $ratingId,
        );

        foreach ($row as $key => $text) {
            if (! preg_match('/^line_(\d+)$/', $key) || $text === '') {
                continue;
            }
            $type = str_starts_with(strtolower($text), 'refer to photo')
                ? ItemLineType::Reference
                : ItemLineType::Defect;
            $this->lines->create(
                item: $item,
                type: $type,
                text: $text,
                source: ChangeEventSource::Import,
                userId: $userId,
            );
        }

        $photoNames = array_filter(array_map('trim', explode(',', $row['photo_file_name'] ?? '')));
        foreach ($photoNames as $photoName) {
            if (! isset($photos[$photoName])) {
                throw new RuntimeException("Photo {$photoName} is not in the zip.");
            }
            $this->storePhoto($section, $item, $photoName, $photos[$photoName], $userId);
        }
    }

    private function findOrCreateArea(
        AuditSection $section,
        ?string $parentId,
        int $number,
        string $name,
        ?string $userId,
    ): Area {
        $query = Area::query()
            ->where('audit_section_id', $section->id)
            ->where('number', $number);
        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        $existing = $query->first();
        if ($existing !== null) {
            return $existing;
        }

        return $this->areas->create(
            section: $section,
            name: $name,
            parentId: $parentId,
            origin: AreaOrigin::AddedWeb,
            source: ChangeEventSource::Import,
            userId: $userId,
            number: $number,
        );
    }

    /**
     * @param  Collection<string, Unit>  $units
     * @return array<int, string>
     */
    private function resolveUnits(string $raw, $units): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        $ids = [];
        foreach (array_filter(array_map('trim', explode(',', $raw))) as $number) {
            $unit = $units->get($number);
            if ($unit === null) {
                throw new RuntimeException("Unknown unit number {$number}.");
            }
            $ids[] = $unit->id;
        }

        return $ids;
    }

    private function storePhoto(AuditSection $section, Item $item, string $fileName, string $bytes, ?string $userId): void
    {
        $extension = pathinfo($fileName, PATHINFO_EXTENSION) ?: 'jpg';
        $stored = $this->files->put($bytes, $extension);
        $lastPosition = FractionalIndex::max(Photo::query()->where('item_id', $item->id)->pluck('position'));

        $photo = new Photo;
        $photo->tenant_id = $section->tenant_id;
        $photo->item_id = $item->id;
        $photo->audit_section_id = $section->id;
        $photo->kind = PhotoKind::Finding;
        $photo->position = FractionalIndex::between($lastPosition, null);
        $photo->storage_key = $stored['storage_key'];
        $photo->sha256 = $stored['sha256'];
        $photo->width = $stored['width'];
        $photo->height = $stored['height'];
        $photo->mime = $stored['mime'];
        $photo->bytes = $stored['bytes'];
        $photo->upload_status = PhotoUploadStatus::Stored;
        $photo->assignment = PhotoAssignment::Assigned;
        $photo->save();

        $this->changes->record(
            auditSectionId: $section->id,
            action: ChangeEventAction::Create,
            entityType: 'photo',
            entityId: $photo->id,
            newValue: [
                'item_id' => $item->id,
                'file_name' => $fileName,
                'storage_key' => $photo->storage_key,
            ],
            source: ChangeEventSource::Import,
            userId: $userId,
        );
    }
}
