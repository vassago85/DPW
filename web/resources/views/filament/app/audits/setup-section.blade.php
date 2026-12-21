<x-filament-panels::page>
    <style>
        .dpw-setup { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(18rem, 1fr); gap: 1.25rem; }
        .dpw-setup-help { color: #4b5563; margin: 0 0 1rem; }
        .dpw-tree, .dpw-team { display: flex; flex-direction: column; gap: 0.4rem; }
        .dpw-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.55rem 0.7rem; border: 1px solid color-mix(in srgb, currentColor 18%, transparent); border-radius: 0.5rem; background: color-mix(in srgb, currentColor 6%, transparent); color: inherit; }
        .dpw-row[draggable="true"] { cursor: grab; }
        .dpw-sub { margin-left: 1.25rem; }
        .dpw-item { margin-left: 2.5rem; }
        .dpw-grow { flex: 1; }
        .dpw-muted { color: color-mix(in srgb, currentColor 65%, transparent); font-size: 0.85rem; }
        .dpw-badge { font-size: 0.75rem; padding: 0.1rem 0.45rem; border-radius: 999px; background: color-mix(in srgb, currentColor 12%, transparent); }
        .dpw-badge-site { background: #fef3c7; color: #92400e; }
        .dpw-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0.75rem 0 1rem; }
        .dpw-form { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem; }
        .dpw-form input, .dpw-form select { min-height: 2.5rem; padding: 0.35rem 0.6rem; border: 1px solid #d1d5db; border-radius: 0.4rem; }
        .dpw-reject { margin-top: 0.75rem; font-size: 0.875rem; }
        @media (max-width: 900px) { .dpw-setup { grid-template-columns: 1fr; } }
    </style>

    <p class="dpw-setup-help">Build the structure, then give people their roles and areas.</p>

    @if (count($this->sections()) > 1)
        <div class="dpw-actions">
            @foreach ($this->sections() as $other)
                <a href="{{ \App\Filament\App\Resources\Audits\AuditResource::getUrl('setup', ['record' => $this->audit(), 'section' => $other->id]) }}">
                    Section {{ $other->sectionTemplate?->code }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="dpw-actions">
        @if ($this->canCopy())
            <x-filament::button wire:click="copyLastYear" color="gray">
                Copy structure from {{ $this->previousYear() }}
            </x-filament::button>
        @endif
        @if ($this->canEditSetup())
            <x-filament::button wire:click="downloadTemplate" color="gray">
                Download import template
            </x-filament::button>
        @endif
        <x-filament::button tag="a" href="{{ \App\Filament\App\Resources\Audits\AuditResource::getUrl('edit', ['record' => $this->audit()]) }}" color="gray">
            Audit details
        </x-filament::button>
    </div>

    <div class="dpw-setup">
        <x-filament::section>
            <x-slot name="heading">Structure</x-slot>

            <div class="dpw-tree" x-data="{
                dragId: null,
                start(id) { this.dragId = id },
                dropArea(parentId, ids) {
                    if (!this.dragId) return;
                    const next = ids.filter(id => id !== this.dragId);
                    const target = event.currentTarget.dataset.id;
                    const at = next.indexOf(target);
                    next.splice(at < 0 ? next.length : at, 0, this.dragId);
                    $wire.reorderAreas(parentId, next);
                    this.dragId = null;
                },
                dropItem(areaId, ids) {
                    if (!this.dragId) return;
                    const next = ids.filter(id => id !== this.dragId);
                    const target = event.currentTarget.dataset.id;
                    const at = next.indexOf(target);
                    next.splice(at < 0 ? next.length : at, 0, this.dragId);
                    $wire.reorderItems(areaId, next);
                    this.dragId = null;
                }
            }">
                @php $areaIds = collect($this->tree())->pluck('id')->all(); @endphp
                @forelse ($this->tree() as $area)
                    <div class="dpw-row" draggable="{{ $this->canEditSetup() ? 'true' : 'false' }}"
                         data-id="{{ $area['id'] }}"
                         @dragstart="start('{{ $area['id'] }}')"
                         @dragover.prevent
                         @drop.prevent="dropArea(null, {{ json_encode($areaIds) }})">
                        <span class="dpw-muted">⋮⋮</span>
                        <strong class="dpw-grow">{{ $area['number'] }}. {{ $area['name'] }}</strong>
                        @if ($area['item_count'] > 0)
                            <button type="button" class="dpw-muted" wire:click="toggleArea('{{ $area['id'] }}')">{{ $area['item_count'] }} items</button>
                        @endif
                        @if ($area['origin'] === 'added_site')
                            <span class="dpw-badge dpw-badge-site">New, added on site</span>
                        @endif
                        @if ($this->canEditSetup())
                            <x-filament::button size="xs" color="gray" wire:click="$set('subAreaParentId', '{{ $area['id'] }}')">+ Sub area</x-filament::button>
                            <x-filament::button size="xs" color="gray" wire:click="addItem('{{ $area['id'] }}')">+ Item</x-filament::button>
                        @endif
                    </div>

                    @php $rootItemIds = collect($area['items'])->pluck('id')->all(); @endphp
                    @if (in_array($area['id'], $this->openAreaIds, true))
                        @foreach ($area['items'] as $item)
                            <div class="dpw-row dpw-item" draggable="{{ $this->canEditSetup() ? 'true' : 'false' }}"
                                 data-id="{{ $item['id'] }}"
                                 @dragstart="start('{{ $item['id'] }}')"
                                 @dragover.prevent
                                 @drop.prevent="dropItem('{{ $area['id'] }}', {{ json_encode($rootItemIds) }})">
                                <span class="dpw-muted">⋮⋮</span>
                                <span class="dpw-grow">{{ $item['label'] }}</span>
                                @if ($item['rating'])
                                    <span class="dpw-badge">{{ $item['rating'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    @endif

                    @php $subIds = collect($area['children'])->pluck('id')->all(); @endphp
                    @foreach ($area['children'] as $sub)
                        <div class="dpw-row dpw-sub" draggable="{{ $this->canEditSetup() ? 'true' : 'false' }}"
                             data-id="{{ $sub['id'] }}"
                             @dragstart="start('{{ $sub['id'] }}')"
                             @dragover.prevent
                             @drop.prevent="dropArea('{{ $area['id'] }}', {{ json_encode($subIds) }})">
                            <span class="dpw-muted">⋮⋮</span>
                            <strong class="dpw-grow">{{ $sub['number'] }}. {{ $sub['name'] }}</strong>
                            @if ($sub['item_count'] > 0)
                                <button type="button" class="dpw-muted" wire:click="toggleArea('{{ $sub['id'] }}')">{{ $sub['item_count'] }} items</button>
                            @endif
                            @if ($sub['origin'] === 'added_site')
                                <span class="dpw-badge dpw-badge-site">New, added on site</span>
                            @endif
                            @if ($this->canEditSetup())
                                <x-filament::button size="xs" color="gray" wire:click="addItem('{{ $sub['id'] }}')">+ Item</x-filament::button>
                            @endif
                        </div>
                        @php $itemIds = collect($sub['items'])->pluck('id')->all(); @endphp
                        @if (in_array($sub['id'], $this->openAreaIds, true))
                        @foreach ($sub['items'] as $item)
                            <div class="dpw-row dpw-item" draggable="{{ $this->canEditSetup() ? 'true' : 'false' }}"
                                 data-id="{{ $item['id'] }}"
                                 @dragstart="start('{{ $item['id'] }}')"
                                 @dragover.prevent
                                 @drop.prevent="dropItem('{{ $sub['id'] }}', {{ json_encode($itemIds) }})">
                                <span class="dpw-muted">⋮⋮</span>
                                <span class="dpw-grow">{{ $item['label'] }}</span>
                                @if ($item['rating'])
                                    <span class="dpw-badge">{{ $item['rating'] }}</span>
                                @endif
                            </div>
                        @endforeach
                        @endif
                    @endforeach
                @empty
                    <p class="dpw-muted">No areas yet. Copy last year, import a spreadsheet, or add an area.</p>
                @endforelse
            </div>

            <p class="dpw-muted" style="margin-top:0.75rem;">Drag to reorder. Numbers update by themselves. Areas added on the phone show here after sync.</p>

            @if ($this->canEditSetup())
                <div class="dpw-form">
                    <input type="text" wire:model="newAreaName" placeholder="Area name">
                    <x-filament::button wire:click="addArea">+ Area</x-filament::button>
                </div>
                @if ($this->subAreaParentId)
                    <div class="dpw-form">
                        <input type="text" wire:model="newSubAreaName" placeholder="Sub area name">
                        <x-filament::button wire:click="addSubArea">Add sub area</x-filament::button>
                    </div>
                @endif

                <div class="dpw-form">
                    <input type="file" wire:model="spreadsheet" accept=".xlsx,.xls" aria-label="Spreadsheet">
                    <input type="file" wire:model="photosZip" accept=".zip" aria-label="Photos zip">
                    <x-filament::button wire:click="startImport">Import spreadsheet</x-filament::button>
                </div>
            @endif

            @if ($import = $this->latestImport())
                <div class="dpw-reject">
                    <strong>Last import:</strong> {{ $import->status }}.
                    {{ $import->imported_count }} imported, {{ $import->rejected_count }} rejected.
                    @if ($import->error)
                        {{ $import->error }}
                    @endif
                    @foreach ($import->rejected_rows ?? [] as $rejected)
                        <div>Row {{ $rejected['row'] }}: {{ $rejected['reason'] }}</div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Team for this audit</x-slot>

            <div class="dpw-team">
                <div class="dpw-row">
                    <strong class="dpw-grow">Person</strong>
                    <span>Role here</span>
                    <span>Areas</span>
                </div>
                @foreach ($this->team() as $member)
                    <div class="dpw-row">
                        <span class="dpw-grow">{{ $member['name'] }}</span>
                        <span>{{ $member['role_label'] }}</span>
                        <span>{{ $member['areas'] }}</span>
                        @if ($this->canEditSetup())
                            <x-filament::button size="xs" color="gray" wire:click="removeTeamMember('{{ $member['id'] }}')">Remove</x-filament::button>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="dpw-muted" style="margin-top:0.75rem;">Roles are per audit. Anyone can still edit outside their areas, with a warning.</p>

            @if ($this->canEditSetup())
                <div class="dpw-form">
                    <select wire:model="teamUserId">
                        <option value="">Person</option>
                        @foreach ($this->people() as $person)
                            <option value="{{ $person['id'] }}">{{ $person['name'] }}</option>
                        @endforeach
                    </select>
                    <select wire:model="teamRole">
                        <option value="lead_auditor">Lead auditor</option>
                        <option value="auditor">Auditor</option>
                        <option value="reviewer">Reviewer</option>
                        <option value="approver">Approver</option>
                        <option value="inspector">Inspector</option>
                    </select>
                    <input type="text" wire:model="teamAreas" placeholder="Areas, e.g. 1, 2, 3 or All">
                    <x-filament::button wire:click="saveTeamMember">+ Person</x-filament::button>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
