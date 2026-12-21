<x-filament-panels::page>
    <style>
        .dpw-setup { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(18rem, 0.9fr); gap: 1.25rem; align-items: start; }
        .dpw-setup-help { color: color-mix(in srgb, currentColor 62%, transparent); margin: 0 0 1rem; }
        .dpw-tree, .dpw-team { display: flex; flex-direction: column; gap: 0.45rem; }
        .dpw-row { display: flex; align-items: center; gap: 0.55rem; padding: 0.55rem 0.7rem; border-radius: 0.7rem; color: inherit; min-height: 2.85rem; }
        .dpw-area { background: color-mix(in srgb, #0B2545 9%, transparent); border: 1px solid color-mix(in srgb, #0B2545 16%, transparent); border-left: 4px solid #0B2545; }
        .dpw-sub { margin-left: 1.15rem; background: color-mix(in srgb, #F2A900 12%, transparent); border: 1px solid color-mix(in srgb, #F2A900 28%, transparent); border-left: 4px solid #F2A900; }
        .dpw-item { margin-left: 2.3rem; background: color-mix(in srgb, currentColor 4%, transparent); border: 1px dashed color-mix(in srgb, currentColor 16%, transparent); }
        .dpw-row-toggle { cursor: pointer; }
        .dpw-row.is-over { outline: 2px solid #F2A900; outline-offset: 1px; background: color-mix(in srgb, #F2A900 22%, transparent); }
        .dpw-handle { cursor: grab; user-select: none; color: color-mix(in srgb, currentColor 45%, transparent); font-size: 0.95rem; letter-spacing: -0.18em; padding: 0.2rem 0.15rem; line-height: 1; }
        .dpw-handle:active { cursor: grabbing; }
        .dpw-chevron { width: 1.4rem; height: 1.4rem; border: 0; background: transparent; color: color-mix(in srgb, currentColor 55%, transparent); font-size: 0.8rem; cursor: pointer; padding: 0; }
        .dpw-num { min-width: 1.7rem; height: 1.7rem; padding: 0 0.35rem; border-radius: 999px; background: #0B2545; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem; flex: none; }
        .dpw-sub .dpw-num { background: #8a6200; }
        .dpw-item .dpw-num { background: color-mix(in srgb, #0B2545 82%, #fff); }
        .dpw-grow { flex: 1; min-width: 0; }
        .dpw-name { width: 100%; border: 0; background: transparent; color: inherit; font: inherit; font-weight: 650; min-height: 2rem; padding: 0.1rem 0; }
        .dpw-name:focus { outline: none; box-shadow: 0 2px 0 #F2A900; }
        .dpw-muted { color: color-mix(in srgb, currentColor 62%, transparent); font-size: 0.85rem; }
        .dpw-count { font-size: 0.75rem; color: color-mix(in srgb, currentColor 58%, transparent); white-space: nowrap; }
        .dpw-badge { font-size: 0.72rem; font-weight: 700; padding: 0.12rem 0.48rem; border-radius: 999px; background: color-mix(in srgb, currentColor 12%, transparent); }
        .dpw-badge-site { background: #fef3c7; color: #92400e; }
        .dpw-rating { color: #fff; }
        .dpw-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0.75rem 0 1rem; }
        .dpw-form { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem; align-items: center; }
        .dpw-form input, .dpw-form select { min-height: 2.5rem; padding: 0.35rem 0.7rem; border: 1px solid color-mix(in srgb, currentColor 18%, transparent); border-radius: 0.5rem; background: transparent; color: inherit; }
        .dpw-inline { margin: 0.1rem 0 0.2rem 1.15rem; }
        .dpw-reject { margin-top: 0.75rem; font-size: 0.875rem; }
        .dpw-empty { padding: 1.1rem 0.4rem; }
        .dpw-units { position: relative; }
        .dpw-units summary { cursor: pointer; list-style: none; font-size: 0.75rem; font-weight: 650; color: #0B2545; background: color-mix(in srgb, #F2A900 35%, transparent); border-radius: 999px; padding: 0.2rem 0.55rem; }
        .dpw-units summary::-webkit-details-marker { display: none; }
        .dpw-unit-grid { display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.45rem; max-width: 16rem; }
        .dpw-unit { min-width: 2rem; min-height: 2rem; border-radius: 0.45rem; border: 1px solid color-mix(in srgb, #0B2545 25%, transparent); background: transparent; color: inherit; font-weight: 650; cursor: pointer; }
        .dpw-unit.is-on { background: #0B2545; color: #fff; border-color: #0B2545; }
        .dpw-team-head { font-size: 0.75rem; text-transform: none; letter-spacing: 0.01em; color: color-mix(in srgb, currentColor 55%, transparent); background: transparent; border: 0; padding: 0.15rem 0.7rem; min-height: 0; }
        .dpw-role { font-size: 0.75rem; font-weight: 650; padding: 0.12rem 0.5rem; border-radius: 999px; background: color-mix(in srgb, #0B2545 12%, transparent); }
        .dpw-section-pills a { display: inline-flex; align-items: center; min-height: 2.2rem; padding: 0 0.75rem; border-radius: 999px; background: color-mix(in srgb, #0B2545 10%, transparent); color: inherit; text-decoration: none; font-weight: 650; }
        @media (max-width: 900px) { .dpw-setup { grid-template-columns: 1fr; } .dpw-item, .dpw-sub { margin-left: 0.6rem; } }
        .dark .dpw-units summary, [data-theme="dark"] .dpw-units summary { color: #F2A900; }
    </style>

    <p class="dpw-setup-help">Build the structure, then give people their roles and areas.</p>

    @if (count($this->sections()) > 1)
        <div class="dpw-actions dpw-section-pills">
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

    @php
        $tree = $this->tree();
        $units = $this->units();
        $areaIds = collect($tree)->pluck('id')->all();
        $canEdit = $this->canEditSetup();
    @endphp

    <div class="dpw-setup">
        <x-filament::section>
            <x-slot name="heading">Structure</x-slot>

            <div class="dpw-tree" x-data="{
                dragId: null,
                overId: null,
                start(e, id) {
                    this.dragId = id;
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', id);
                },
                over(e, id) {
                    e.preventDefault();
                    this.overId = id;
                },
                leave(id) {
                    if (this.overId === id) this.overId = null;
                },
                dropArea(e, parentId, ids) {
                    e.preventDefault();
                    if (!this.dragId || !ids.includes(this.dragId) || this.dragId === e.currentTarget.dataset.id) {
                        this.dragId = null;
                        this.overId = null;
                        return;
                    }
                    const next = ids.filter(id => id !== this.dragId);
                    const target = e.currentTarget.dataset.id;
                    const at = next.indexOf(target);
                    next.splice(at < 0 ? next.length : at, 0, this.dragId);
                    $wire.reorderAreas(parentId, next);
                    this.dragId = null;
                    this.overId = null;
                },
                dropItem(e, areaId, ids) {
                    e.preventDefault();
                    if (!this.dragId || !ids.includes(this.dragId) || this.dragId === e.currentTarget.dataset.id) {
                        this.dragId = null;
                        this.overId = null;
                        return;
                    }
                    const next = ids.filter(id => id !== this.dragId);
                    const target = e.currentTarget.dataset.id;
                    const at = next.indexOf(target);
                    next.splice(at < 0 ? next.length : at, 0, this.dragId);
                    $wire.reorderItems(areaId, next);
                    this.dragId = null;
                    this.overId = null;
                }
            }">
                @forelse ($tree as $area)
                    @php $areaOpen = in_array($area['id'], $this->openAreaIds, true); @endphp
                    <div class="dpw-row dpw-area dpw-row-toggle"
                         wire:key="area-{{ $area['id'] }}"
                         data-id="{{ $area['id'] }}"
                         wire:click="toggleArea('{{ $area['id'] }}')"
                         :class="overId === '{{ $area['id'] }}' ? 'is-over' : ''"
                         @dragover.prevent="over($event, '{{ $area['id'] }}')"
                         @dragleave="leave('{{ $area['id'] }}')"
                         @drop.prevent="dropArea($event, null, {{ json_encode($areaIds) }})">
                        @if ($canEdit)
                            <span class="dpw-handle" draggable="true" title="Drag to reorder" @click.stop @dragstart.stop="start($event, '{{ $area['id'] }}')">⋮⋮</span>
                        @endif
                        <button type="button" class="dpw-chevron" wire:click.stop="toggleArea('{{ $area['id'] }}')" aria-label="{{ $areaOpen ? 'Collapse area' : 'Expand area' }}">{{ $areaOpen ? '▾' : '▸' }}</button>
                        <span class="dpw-num">{{ $area['number'] }}</span>
                        @if ($canEdit)
                            <span class="dpw-grow" @click.stop>
                                <input class="dpw-name" type="text" value="{{ $area['name'] }}" aria-label="Area name" wire:key="area-name-{{ $area['id'] }}" x-on:input.debounce.400ms="$wire.renameArea('{{ $area['id'] }}', $event.target.value)">
                            </span>
                        @else
                            <strong class="dpw-grow">{{ $area['name'] }}</strong>
                        @endif
                        @if ($area['item_count'] > 0)
                            <span class="dpw-count">{{ $area['item_count'] }} {{ $area['item_count'] === 1 ? 'item' : 'items' }}</span>
                        @endif
                        @if ($area['origin'] === 'added_site')
                            <span class="dpw-badge dpw-badge-site">New, added on site</span>
                        @endif
                        @if ($canEdit)
                            <span @click.stop>
                                <x-filament::button size="xs" color="gray" wire:click="startSubArea('{{ $area['id'] }}')">+ Sub area</x-filament::button>
                            </span>
                            <span @click.stop>
                                <x-filament::button size="xs" color="gray" wire:click="removeArea('{{ $area['id'] }}')" wire:confirm="Remove this area? Sub areas and items under it will also be removed.">
                                    Remove
                                </x-filament::button>
                            </span>
                        @endif
                    </div>

                    @if ($this->subAreaParentId === $area['id'] && $canEdit)
                        <div class="dpw-form dpw-inline" @click.stop>
                            <input type="text" wire:model="newSubAreaName" placeholder="Sub area name" wire:keydown.enter="addSubArea">
                            <x-filament::button wire:click="addSubArea">Add sub area</x-filament::button>
                            <x-filament::button color="gray" wire:click="cancelSubArea">Cancel</x-filament::button>
                        </div>
                    @endif

                    @if ($areaOpen)
                        @if ($area['children'] === [] && $area['items'] === [])
                            <p class="dpw-muted dpw-inline">Add a sub area, then add items under it.</p>
                        @endif
                        @php $rootItemIds = collect($area['items'])->pluck('id')->all(); @endphp
                        @foreach ($area['items'] as $item)
                            @include('filament.app.audits.setup-item', [
                                'item' => $item,
                                'areaId' => $area['id'],
                                'itemIds' => $rootItemIds,
                                'units' => $units,
                                'canEdit' => $canEdit,
                            ])
                        @endforeach

                        @php $subIds = collect($area['children'])->pluck('id')->all(); @endphp
                        @foreach ($area['children'] as $sub)
                            @php $subOpen = in_array($sub['id'], $this->openAreaIds, true); @endphp
                            <div class="dpw-row dpw-sub dpw-row-toggle"
                                 wire:key="sub-{{ $sub['id'] }}"
                                 data-id="{{ $sub['id'] }}"
                                 wire:click="toggleArea('{{ $sub['id'] }}')"
                                 :class="overId === '{{ $sub['id'] }}' ? 'is-over' : ''"
                                 @dragover.prevent="over($event, '{{ $sub['id'] }}')"
                                 @dragleave="leave('{{ $sub['id'] }}')"
                                 @drop.prevent="dropArea($event, '{{ $area['id'] }}', {{ json_encode($subIds) }})">
                                @if ($canEdit)
                                    <span class="dpw-handle" draggable="true" title="Drag to reorder" @click.stop @dragstart.stop="start($event, '{{ $sub['id'] }}')">⋮⋮</span>
                                @endif
                                <button type="button" class="dpw-chevron" wire:click.stop="toggleArea('{{ $sub['id'] }}')" aria-label="{{ $subOpen ? 'Collapse sub area' : 'Expand sub area' }}">{{ $subOpen ? '▾' : '▸' }}</button>
                                <span class="dpw-num">{{ $sub['number'] }}</span>
                                @if ($canEdit)
                                    <span class="dpw-grow" @click.stop>
                                        <input class="dpw-name" type="text" value="{{ $sub['name'] }}" aria-label="Sub area name" wire:key="sub-name-{{ $sub['id'] }}" x-on:input.debounce.400ms="$wire.renameArea('{{ $sub['id'] }}', $event.target.value)">
                                    </span>
                                @else
                                    <strong class="dpw-grow">{{ $sub['name'] }}</strong>
                                @endif
                                @if ($sub['item_count'] > 0)
                                    <span class="dpw-count">{{ $sub['item_count'] }} {{ $sub['item_count'] === 1 ? 'item' : 'items' }}</span>
                                @endif
                                @if ($sub['origin'] === 'added_site')
                                    <span class="dpw-badge dpw-badge-site">New, added on site</span>
                                @endif
                                @if ($canEdit)
                                    <span @click.stop>
                                        <x-filament::button size="xs" color="gray" wire:click="addItem('{{ $sub['id'] }}')">+ Item</x-filament::button>
                                    </span>
                                    <span @click.stop>
                                        <x-filament::button size="xs" color="gray" wire:click="removeArea('{{ $sub['id'] }}')" wire:confirm="Remove this sub area? Items under it will also be removed.">
                                            Remove
                                        </x-filament::button>
                                    </span>
                                @endif
                            </div>
                            @php $itemIds = collect($sub['items'])->pluck('id')->all(); @endphp
                            @if ($subOpen)
                                @foreach ($sub['items'] as $item)
                                    @include('filament.app.audits.setup-item', [
                                        'item' => $item,
                                        'areaId' => $sub['id'],
                                        'itemIds' => $itemIds,
                                        'units' => $units,
                                        'canEdit' => $canEdit,
                                    ])
                                @endforeach
                            @endif
                        @endforeach
                    @endif
                @empty
                    <p class="dpw-muted dpw-empty">No areas yet. Copy last year, import a spreadsheet, or add an area.</p>
                @endforelse
            </div>

            <p class="dpw-muted" style="margin-top:0.85rem;">Drag the handle to reorder. Numbers update by themselves. Type in a name to rename it. Add items under a sub area. Remove takes an item, sub area or area off this section. Areas added on the phone show here after sync.</p>

            @if ($canEdit)
                <div class="dpw-form">
                    <input type="text" wire:model="newAreaName" placeholder="New area name" wire:keydown.enter="addArea">
                    <x-filament::button wire:click="addArea">+ Area</x-filament::button>
                </div>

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
                <div class="dpw-row dpw-team-head">
                    <strong class="dpw-grow">Person</strong>
                    <span>Role here</span>
                    <span>Areas</span>
                </div>
                @foreach ($this->team() as $member)
                    <div class="dpw-row dpw-area">
                        <span class="dpw-grow">{{ $member['name'] }}</span>
                        <span class="dpw-role">{{ $member['role_label'] }}</span>
                        <span class="dpw-muted">{{ $member['areas'] }}</span>
                        @if ($canEdit)
                            <x-filament::button size="xs" color="gray" wire:click="removeTeamMember('{{ $member['id'] }}')">Remove</x-filament::button>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="dpw-muted" style="margin-top:0.75rem;">Roles are per audit. Anyone can still edit outside their areas, with a warning.</p>

            @if ($canEdit)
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
