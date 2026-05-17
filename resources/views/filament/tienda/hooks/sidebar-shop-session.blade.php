@if (filament()->getCurrentPanel()?->getId() === 'tienda' && auth()->check())
    <div class="fi-tienda-sidebar-shift w-full shrink-0 border-t border-gray-200/90 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-900">
        <livewire:tienda.shop-session-sidebar-panel
            wire:key="tienda-shift-sidebar-{{ auth()->id() }}"
        />
    </div>
@endif
