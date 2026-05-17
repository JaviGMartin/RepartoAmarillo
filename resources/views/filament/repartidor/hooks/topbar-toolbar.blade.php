@if (filament()->getCurrentPanel()?->getId() === 'repartidor' && auth()->check())
    <div class="me-2 flex shrink-0 items-center sm:me-4">
        <livewire:repartidor.session-toolbar
            wire:key="repartidor-session-toolbar-{{ auth()->id() }}"
        />
    </div>
@endif
