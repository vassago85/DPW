<div class="dpw-row dpw-item"
     wire:key="item-{{ $item['id'] }}"
     data-id="{{ $item['id'] }}"
     :class="overId === '{{ $item['id'] }}' ? 'is-over' : ''"
     @dragover.prevent="over($event, '{{ $item['id'] }}')"
     @dragleave="leave('{{ $item['id'] }}')"
     @drop.prevent="dropItem($event, '{{ $areaId }}', {{ json_encode($itemIds) }})">
    @if ($canEdit)
        <span class="dpw-handle" draggable="true" title="Drag to reorder" @dragstart.stop="start($event, '{{ $item['id'] }}')">⋮⋮</span>
    @endif
    <span class="dpw-num">{{ $item['number'] }}</span>
    <span class="dpw-grow" @click.stop>
        @if ($canEdit)
            <input class="dpw-name" type="text" value="{{ $item['name'] }}" placeholder="Name this item" aria-label="Item name" wire:key="item-name-{{ $item['id'] }}" x-on:input.debounce.400ms="$wire.renameItem('{{ $item['id'] }}', $event.target.value)">
        @elseif ($item['name'] !== '')
            {{ $item['name'] }}
        @endif
        @if ($item['label'] !== '')
            <span class="dpw-muted">{{ $item['label'] }}</span>
        @endif
    </span>
    @if ($canEdit && count($units) > 0)
        <details class="dpw-units" @click.stop>
            <summary>Mills</summary>
            <div class="dpw-unit-grid">
                @foreach ($units as $unit)
                    <button type="button"
                            class="dpw-unit {{ in_array($unit['id'], $item['unit_ids'], true) ? 'is-on' : '' }}"
                            title="{{ $unit['label'] }}"
                            wire:click="toggleItemUnit('{{ $item['id'] }}', '{{ $unit['id'] }}')">
                        {{ $unit['number'] }}
                    </button>
                @endforeach
            </div>
        </details>
    @endif
    @if ($item['rating'])
        <span class="dpw-badge dpw-rating" style="background: {{ $item['rating_colour'] ?: '#0B2545' }}">{{ $item['rating'] }}</span>
    @endif
    @if ($canEdit)
        <span @click.stop>
            <x-filament::button size="xs" color="gray" wire:click="removeItem('{{ $item['id'] }}')" wire:confirm="Remove this item?">
                Remove
            </x-filament::button>
        </span>
    @endif
</div>
