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
    <span class="dpw-grow">
        @if ($item['label'] !== '')
            {{ $item['label'] }}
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
</div>
