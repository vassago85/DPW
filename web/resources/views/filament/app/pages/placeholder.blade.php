{{-- Shared view for phase W1 placeholder pages. --}}
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Placeholder, built in phase {{ $this->getPhase() }}
        </x-slot>

        <x-slot name="description">
            Reserved so the sidebar matches the product spec.
        </x-slot>

        <div style="display:flex;flex-direction:column;gap:1rem;font-size:0.875rem;line-height:1.5;">
            <p>
                The real screen for <strong>{{ static::getNavigationLabel() }}</strong>
                arrives in phase {{ $this->getPhase() }} of
                <code>docs/CURSOR_PROMPT_WEB.md</code>.
            </p>

            <p>
                Phase W1 ships only the panel shell: brand, navigation
                order, health endpoint and CI. See
                <code>docs/DECISIONS-LOG.md</code> for the exact versions
                installed.
            </p>
        </div>
    </x-filament::section>
</x-filament-panels::page>
