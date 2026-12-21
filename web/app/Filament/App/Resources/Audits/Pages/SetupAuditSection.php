<?php

namespace App\Filament\App\Resources\Audits\Pages;

use App\Domain\Audit\AreaService;
use App\Domain\Audit\CopyStructureService;
use App\Domain\Audit\ItemService;
use App\Domain\Audit\ReorderStructureService;
use App\Domain\Audits\AuditTeamService;
use App\Enums\Audit\AreaOrigin;
use App\Enums\Audit\AuditMemberRole;
use App\Filament\App\Resources\Audits\AuditResource;
use App\Jobs\ImportAuditSectionJob;
use App\Models\Area;
use App\Models\Audit;
use App\Models\AuditMember;
use App\Models\AuditSection;
use App\Models\Item;
use App\Models\SectionImport;
use App\Models\SectionTemplate;
use App\Models\Unit;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class SetupAuditSection extends Page
{
    use InteractsWithRecord;
    use WithFileUploads;

    protected static string $resource = AuditResource::class;

    protected string $view = 'filament.app.audits.setup-section';

    protected static bool $shouldRegisterNavigation = false;

    public string $sectionId = '';

    public ?AuditSection $auditSection = null;

    public string $newAreaName = '';

    public string $newSubAreaName = '';

    public ?string $subAreaParentId = null;

    public ?string $newItemAreaId = null;

    public string $teamUserId = '';

    public string $teamRole = 'auditor';

    public string $teamAreas = '';

    public $spreadsheet = null;

    public $photosZip = null;

    /** @var array<int, string> */
    public array $openAreaIds = [];

    public function mount(int|string $record, string $section): void
    {
        $this->record = $this->resolveRecord($record);
        $this->authorizeAccess();

        $audit = $this->audit();
        $this->sectionId = $section;
        $this->auditSection = AuditSection::query()
            ->where('audit_id', $audit->id)
            ->whereKey($section)
            ->firstOrFail();
    }

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;
        if (! $record instanceof Audit) {
            return AuditResource::canViewAny();
        }

        return AuditResource::canView($record);
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::canAccess(['record' => $this->audit()]), 403);
    }

    public function getTitle(): string
    {
        $template = $this->auditSection?->sectionTemplate;
        $code = $template->code ?? '';
        $name = trim((string) ($template->name ?? ''));
        if ($name === '' || strcasecmp($name, 'Section '.$code) === 0) {
            $name = trim((string) ($this->audit()->site->name ?? ''));
        }

        return trim('Set up Section '.$code.($name !== '' ? ', '.$name : ''));
    }

    public function getHeading(): string
    {
        return $this->getTitle();
    }

    public function audit(): Audit
    {
        /** @var Audit $audit */
        $audit = $this->getRecord();

        return $audit;
    }

    public function canEditSetup(): bool
    {
        $user = auth()->user();

        return $user instanceof User && AuditResource::canEdit($this->audit());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function tree(): array
    {
        $section = $this->section();
        $template = $section->sectionTemplate;
        $units = Unit::query()
            ->where('section_template_id', $section->section_template_id)
            ->get()
            ->keyBy('id');

        $areas = Area::query()
            ->where('audit_section_id', $section->id)
            ->whereNull('parent_id')
            ->get()
            ->sortBy(fn (Area $area) => $area->position, SORT_STRING)
            ->values();

        return $areas->map(function (Area $area) use ($units, $template) {
            $subs = Area::query()
                ->where('parent_id', $area->id)
                ->get()
                ->sortBy(fn (Area $sub) => $sub->position, SORT_STRING)
                ->values()
                ->map(fn (Area $sub) => $this->areaNode($sub, $units, $template))
                ->all();

            $node = $this->areaNode($area, $units, $template);
            $node['children'] = $subs;

            return $node;
        })->all();
    }

    /**
     * @param  Collection<string, Unit>  $units
     * @return array<string, mixed>
     */
    private function areaNode(Area $area, Collection $units, ?SectionTemplate $template): array
    {
        $itemRows = Item::query()
            ->where('area_id', $area->id)
            ->with('rating')
            ->get()
            ->sortBy(fn (Item $item) => $item->position, SORT_STRING)
            ->values();

        $items = [];
        foreach ($itemRows as $item) {
            $number = str_pad((string) $item->number, 2, '0', STR_PAD_LEFT);
            $unitLabel = $this->itemUnitLabel($item, $units, $template);
            $items[] = [
                'id' => $item->id,
                'number' => $number,
                'label' => $unitLabel === '' ? $number : $number.'. '.$unitLabel,
                'rating' => $item->rating?->code,
            ];
        }

        return [
            'id' => $area->id,
            'number' => $area->number,
            'name' => $area->name,
            'origin' => $area->origin->value,
            'item_count' => count($items),
            'items' => $items,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function team(): array
    {
        $members = AuditMember::query()
            ->where('audit_id', $this->audit()->id)
            ->with('user')
            ->orderBy('role')
            ->get();

        $rows = [];
        foreach ($members as $member) {
            $rows[] = [
                'id' => $member->id,
                'name' => $member->user->name ?? 'Unknown',
                'role' => $member->role->value,
                'role_label' => $this->roleLabel($member->role),
                'areas' => $this->areaLabel($member->area_ids),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, AuditSection>
     */
    public function sections(): array
    {
        return $this->audit()->sections()->with('sectionTemplate')->get()->all();
    }

    public function previousYear(): ?int
    {
        return $this->audit()->previousAudit?->year;
    }

    public function canCopy(): bool
    {
        return $this->canEditSetup()
            && $this->previousYear() !== null
            && ! Area::query()->where('audit_section_id', $this->section()->id)->exists();
    }

    public function latestImport(): ?SectionImport
    {
        return SectionImport::query()
            ->where('audit_section_id', $this->section()->id)
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function people(): array
    {
        return User::query()
            ->where('tenant_id', $this->audit()->tenant_id)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    public function toggleArea(string $areaId): void
    {
        if (in_array($areaId, $this->openAreaIds, true)) {
            $this->openAreaIds = array_values(array_filter(
                $this->openAreaIds,
                fn (string $id) => $id !== $areaId
            ));

            return;
        }

        $this->openAreaIds[] = $areaId;
    }

    public function addArea(?string $name = null): void
    {
        $this->guardEdit();
        $name = trim($name ?? $this->newAreaName);
        if ($name === '') {
            Notification::make()->title('Enter an area name.')->danger()->send();

            return;
        }

        app(AreaService::class)->create(
            section: $this->section(),
            name: $name,
            origin: AreaOrigin::AddedWeb,
            userId: auth()->id(),
        );
        $this->newAreaName = '';
    }

    public function addSubArea(?string $parentId = null, ?string $name = null): void
    {
        $this->guardEdit();
        $parentId ??= $this->subAreaParentId;
        $name = trim($name ?? $this->newSubAreaName);
        if ($parentId === null || $name === '') {
            Notification::make()->title('Pick an area and enter a sub area name.')->danger()->send();

            return;
        }

        app(AreaService::class)->create(
            section: $this->section(),
            name: $name,
            parentId: $parentId,
            origin: AreaOrigin::AddedWeb,
            userId: auth()->id(),
        );
        $this->newSubAreaName = '';
        $this->subAreaParentId = null;
    }

    public function addItem(?string $areaId = null): void
    {
        $this->guardEdit();
        $areaId ??= $this->newItemAreaId;
        $area = Area::query()->where('audit_section_id', $this->section()->id)->whereKey($areaId)->first();
        if ($area === null) {
            Notification::make()->title('Pick an area or sub area first.')->danger()->send();

            return;
        }

        app(ItemService::class)->create(area: $area, userId: auth()->id());
        $this->newItemAreaId = null;
    }

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorderAreas(?string $parentId, array $orderedIds): void
    {
        $this->guardEdit();
        app(ReorderStructureService::class)->reorderAreas(
            section: $this->section(),
            parentId: $parentId,
            orderedIds: $orderedIds,
            userId: auth()->id(),
        );
    }

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorderItems(string $areaId, array $orderedIds): void
    {
        $this->guardEdit();
        $area = Area::query()->whereKey($areaId)->firstOrFail();
        app(ReorderStructureService::class)->reorderItems(
            area: $area,
            orderedIds: $orderedIds,
            userId: auth()->id(),
        );
    }

    public function copyLastYear(): void
    {
        $this->guardEdit();
        try {
            app(CopyStructureService::class)->copy($this->section(), auth()->id());
            Notification::make()->title('Structure copied from last year.')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function saveTeamMember(): void
    {
        $this->guardEdit();
        if ($this->teamUserId === '') {
            Notification::make()->title('Pick a person.')->danger()->send();

            return;
        }

        $areaIds = null;
        $raw = trim($this->teamAreas);
        if ($raw !== '' && strtolower($raw) !== 'all') {
            $numbers = array_filter(array_map('trim', explode(',', $raw)));
            $areaIds = Area::query()
                ->where('audit_section_id', $this->section()->id)
                ->whereNull('parent_id')
                ->whereIn('number', $numbers)
                ->pluck('id')
                ->all();
        }

        try {
            app(AuditTeamService::class)->assign(
                audit: $this->audit(),
                userId: $this->teamUserId,
                role: AuditMemberRole::from($this->teamRole),
                areaIds: $areaIds,
                actorId: auth()->id(),
            );
            $this->teamUserId = '';
            $this->teamAreas = '';
            Notification::make()->title('Team updated.')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function removeTeamMember(string $memberId): void
    {
        $this->guardEdit();
        try {
            app(AuditTeamService::class)->remove($this->audit(), $memberId);
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function startImport(): void
    {
        $this->guardEdit();
        $this->validate([
            'spreadsheet' => ['required', 'file', 'mimes:xlsx,xls'],
            'photosZip' => ['nullable', 'file', 'mimes:zip'],
        ]);

        $spreadsheetPath = $this->storeUpload($this->spreadsheet, 'xlsx');
        $zipPath = $this->photosZip !== null ? $this->storeUpload($this->photosZip, 'zip') : null;

        $import = SectionImport::query()->create([
            'tenant_id' => $this->audit()->tenant_id,
            'audit_section_id' => $this->section()->id,
            'status' => 'queued',
            'spreadsheet_path' => $spreadsheetPath,
            'photos_zip_path' => $zipPath,
            'requested_by' => auth()->id(),
        ]);

        ImportAuditSectionJob::dispatch($import->id);

        $this->spreadsheet = null;
        $this->photosZip = null;

        Notification::make()->title('Import queued. Refresh this page to see the result.')->success()->send();
    }

    public function downloadTemplate()
    {
        $path = base_path('../docs/import-template.xlsx');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'import-template.xlsx');
    }

    private function storeUpload(mixed $file, string $extension): string
    {
        if (! $file instanceof TemporaryUploadedFile) {
            throw new \RuntimeException('Choose a file to import.');
        }

        return $file->storeAs('imports/'.$this->section()->id, uniqid('import-', true).'.'.$extension, 'local');
    }

    private function section(): AuditSection
    {
        if ($this->auditSection === null) {
            $this->auditSection = AuditSection::query()->findOrFail($this->sectionId);
        }

        return $this->auditSection;
    }

    private function guardEdit(): void
    {
        abort_unless($this->canEditSetup(), 403);
    }

    private function roleLabel(AuditMemberRole $role): string
    {
        return match ($role) {
            AuditMemberRole::LeadAuditor => 'Lead auditor',
            AuditMemberRole::Auditor => 'Auditor',
            AuditMemberRole::Reviewer => 'Reviewer',
            AuditMemberRole::Approver => 'Approver',
            AuditMemberRole::Inspector => 'Inspector',
        };
    }

    /**
     * @param  array<int, string>|null  $areaIds
     */
    private function areaLabel(?array $areaIds): string
    {
        if ($areaIds === null || $areaIds === []) {
            return 'All';
        }

        $numbers = Area::query()->whereIn('id', $areaIds)->orderBy('number')->pluck('number')->all();

        return $numbers === [] ? 'All' : implode(', ', $numbers);
    }

    /**
     * @param  Collection<string, Unit>  $units
     */
    private function itemUnitLabel(Item $item, Collection $units, ?SectionTemplate $template): string
    {
        $ids = $item->unit_ids ?? [];
        if ($ids === []) {
            return '';
        }

        $numbers = [];
        foreach ($ids as $id) {
            $unit = $units->get($id);
            if ($unit !== null) {
                $numbers[] = $unit->number;
            }
        }
        sort($numbers);
        if ($numbers === []) {
            return '';
        }

        $singular = trim((string) ($template->unit_label_singular ?? 'Unit'));
        $plural = trim((string) ($template->unit_label_plural ?? 'Units'));
        $word = count($numbers) === 1 ? $singular : $plural;
        $word = mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');

        return $word.' '.implode(', ', $numbers);
    }
}
