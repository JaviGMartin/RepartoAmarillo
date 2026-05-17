{{-- Un solo nodo raíz: Livewire 3 asocia wire:click al padre si hay varios raíz (p. ej. script @once + widget). --}}
<div class="fi-wi-schedule-grid-editor-root">
@php
    $rowPx = 8;
    $steps = 144;
    $days = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::dayColumnOrder();
    $labels = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::orderedDays();
    $timeOptionsStart = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::tenMinuteSelectOptions(false);
    $timeOptionsEnd = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::tenMinuteSelectOptions(true);
@endphp

@once
    <script>
        document.addEventListener('alpine:init', () => {
            if (window.__scheduleDayColumnAlpine) {
                return;
            }
            window.__scheduleDayColumnAlpine = true;
            Alpine.data('scheduleDayColumn', ({dow, rowPx}) => ({
                dow,
                rowPx,
                _grid: null,
                init() {
                    this._grid = this.$el.querySelector('[data-grid-body]');
                },
                lw() {
                    const root = this.$el.closest('[wire\\:id]');
                    if (!root) {
                        return null;
                    }

                    return Livewire.find(root.getAttribute('wire:id'));
                },
                stepFromEvent(ev) {
                    const r = this._grid.getBoundingClientRect();
                    return Math.max(0, Math.min(143, Math.floor((ev.clientY - r.top) / this.rowPx)));
                },
                onCanvasMouseDown(ev) {
                    if (ev.button !== 0) {
                        return;
                    }
                    if (ev.target.closest('[data-slot-block]') || ev.target.closest('[data-resize-handle]')) {
                        return;
                    }
                    const comp = this.lw();
                    if (!comp) {
                        return;
                    }
                    const a = this.stepFromEvent(ev);
                    let b = a;
                    const move = (e) => {
                        b = this.stepFromEvent(e);
                    };
                    const up = () => {
                        window.removeEventListener('mousemove', move);
                        window.removeEventListener('mouseup', up);
                        const lo = Math.min(a, b);
                        const hi = Math.max(a, b);
                        comp.call('createRangeFromSteps', this.dow, lo, hi);
                    };
                    window.addEventListener('mousemove', move);
                    window.addEventListener('mouseup', up);
                },
                beginResize(ev, slotId, edge, startStep, endStep) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    const comp = this.lw();
                    if (!comp) {
                        return;
                    }
                    let lo = startStep;
                    let hi = endStep;
                    const move = (e) => {
                        const step = this.stepFromEvent(e);
                        if (edge === 'end') {
                            hi = Math.max(lo, step);
                        } else {
                            lo = Math.min(hi, step);
                        }
                    };
                    const up = () => {
                        window.removeEventListener('mousemove', move);
                        window.removeEventListener('mouseup', up);
                        comp.call('updateSlotInclusiveSteps', slotId, lo, hi);
                    };
                    window.addEventListener('mousemove', move);
                    window.addEventListener('mouseup', up);
                },
            }));
        });
    </script>
@endonce

<x-filament-widgets::widget class="fi-wi-schedule-grid">
    <x-filament::section class="w-full max-w-none">
        <x-slot name="heading">
            Cuadrícula semanal · arrastrar y copiar
        </x-slot>
        <x-slot name="description">
            <span class="text-sm text-gray-600 dark:text-gray-400">
                Dibuje franjas arrastrando en el fondo de cada día (pasos de 10 min). Arrastre los bordes de un bloque para alargarlo o acortarlo.
                Use <strong>Copiar día</strong> para replicar todas las franjas de un día en otros. Pulse el centro del bloque para tarifa y ventana del lote.
            </span>
        </x-slot>

        @if ($this->record === null)
            <p class="text-sm text-gray-500 dark:text-gray-400">Guarde el horario primero para poder añadir franjas.</p>
        @else
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <x-filament::button wire:click="openCopyDayModal" size="sm" color="gray" outlined>
                    Copiar día a…
                </x-filament::button>
                <x-filament::button wire:click="openCreate" size="sm" color="primary">
                    Añadir con formulario
                </x-filament::button>
            </div>

            {{-- Grid CSS estándar: hora fija + 7 columnas repartiendo el ancho disponible --}}
            <div
                class="w-full max-w-none rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 overflow-hidden shadow-sm"
            >
                <div
                    class="grid w-full border-b border-gray-200 dark:border-white/10 bg-gray-100/90 dark:bg-gray-800/90 text-xs font-semibold text-gray-800 dark:text-gray-100"
                    style="grid-template-columns: 3rem repeat(7, minmax(0.5rem, 1fr));"
                >
                    <div class="border-r border-gray-200 dark:border-white/10" aria-hidden="true"></div>
                    @foreach ($days as $dow)
                        <div class="min-w-0 border-r border-gray-200 dark:border-white/10 py-2 px-1 text-center last:border-r-0">
                            {{ $labels[$dow] }}
                        </div>
                    @endforeach
                </div>

                <div
                    class="grid w-full"
                    style="grid-template-columns: 3rem repeat(7, minmax(0.5rem, 1fr));"
                >
                    <div class="border-r border-gray-200 dark:border-white/10 bg-gray-50/80 dark:bg-gray-950/40"
                         style="min-height: {{ $steps * $rowPx }}px">
                        @for ($step = 0; $step < $steps; $step++)
                            @php $showHour = $step % 6 === 0; @endphp
                            <div class="flex items-start justify-end pr-1 text-[10px] leading-none text-gray-500 dark:text-gray-400"
                                 style="height: {{ $rowPx }}px">
                                @if ($showHour)
                                    <span>{{ sprintf('%02d:00', intdiv($step, 6)) }}</span>
                                @endif
                            </div>
                        @endfor
                    </div>

                    @foreach ($days as $dow)
                        @php $columnSlots = $this->slotsForDay($dow); @endphp
                        <div class="relative w-full border-r border-gray-200 dark:border-white/10 last:border-r-0"
                             x-data="scheduleDayColumn({ dow: @js($dow), rowPx: @js($rowPx) })">

                            <div class="relative w-full bg-gray-50/30 dark:bg-gray-950/20 cursor-crosshair"
                                 data-grid-body
                                 style="height: {{ $steps * $rowPx }}px"
                                 @mousedown="onCanvasMouseDown($event)">

                                @for ($step = 0; $step < $steps; $step++)
                                    @if ($step % 6 === 0)
                                        <div class="absolute left-0 right-0 border-t border-gray-200 dark:border-white/10 pointer-events-none"
                                             style="top: {{ $step * $rowPx }}px"></div>
                                    @endif
                                @endfor

                                @foreach ($columnSlots as $slot)
                                    @php
                                        $endRaw = (string) $slot->ends_at;
                                        $startHi = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::extractHiForGrid((string) $slot->starts_at);
                                        $endHi = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::extractHiForGrid($endRaw);
                                        $endLabel = str_starts_with($endHi, '23:59') ? '23:59' : $endHi;
                                        $ss = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::startHiToInclusiveStartStep($startHi);
                                        $se = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::endHiToInclusiveEndStep($endLabel);
                                        $top = $ss * $rowPx;
                                        $vEnd = \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::visualEndStepForSlot($endRaw);
                                        $h = max($rowPx * 0.5, ($vEnd - $ss) * $rowPx);
                                    @endphp
                                    <div wire:key="slot-{{ $slot->id }}-{{ $slot->starts_at }}-{{ $slot->ends_at }}"
                                         data-slot-block
                                         class="absolute z-10 rounded-lg border border-amber-600 bg-amber-200/90 shadow-md group overflow-hidden dark:border-amber-500 dark:bg-amber-600/50"
                                         style="top: {{ $top }}px; height: {{ $h }}px; left: 0.25rem; width: calc(100% - 0.5rem); box-sizing: border-box;">

                                        <div data-resize-handle
                                             class="absolute top-0 left-0 right-0 h-2.5 cursor-ns-resize z-30 bg-amber-500/30 hover:bg-amber-500/50 border-b border-amber-600/30 dark:border-amber-400/40"
                                             title="Arrastrar para cambiar inicio"
                                             @mousedown="beginResize($event, {{ $slot->id }}, 'start', {{ $ss }}, {{ $se }})"></div>

                                        <button type="button"
                                                wire:click="openEdit({{ $slot->id }})"
                                                @mousedown.stop
                                                class="absolute inset-x-0 top-2.5 bottom-2.5 z-20 flex flex-col justify-center px-1 text-left transition group-hover:bg-amber-500/20 dark:group-hover:bg-amber-500/20">
                                            <span class="font-mono text-[10px] font-semibold text-amber-950 truncate dark:text-amber-50">
                                                {{ \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::extractHiForGrid((string) $slot->starts_at) }}–{{ \App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::extractHiForGrid((string) $slot->ends_at) }}
                                            </span>
                                            <span class="text-[9px] text-amber-900/90 truncate dark:text-amber-100/90">{{ $slot->fee_key }} · lote {{ (int) $slot->max_window_minutes }}m</span>
                                        </button>

                                        <div data-resize-handle
                                             class="absolute bottom-0 left-0 right-0 h-2.5 cursor-ns-resize z-30 bg-amber-500/30 hover:bg-amber-500/50 border-t border-amber-600/30 dark:border-amber-400/40"
                                             title="Arrastrar para cambiar fin"
                                             @mousedown="beginResize($event, {{ $slot->id }}, 'end', {{ $ss }}, {{ $se }})"></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-filament::section>

    @if ($showCopyModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" wire:click.self="closeCopyModal">
            <div class="w-full max-w-md rounded-xl bg-white dark:bg-gray-900 shadow-xl border border-gray-200 dark:border-white/10 p-6 space-y-4"
                 @click.stop>
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Copiar franjas de un día</h3>
                    <button type="button" wire:click="closeCopyModal"
                            class="rounded p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xl leading-none">&times;</button>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Se reemplazarán <strong>todas</strong> las franjas de los días marcados por una copia del día origen (mismas horas, tarifa y ventana del lote).
                </p>
                <div>
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Copiar desde</label>
                    <select wire:model="copySourceDay"
                            class="fi-input block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm">
                        @foreach ($labels as $d => $lab)
                            <option value="{{ $d }}">{{ $lab }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <span class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-2">Aplicar a</span>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($labels as $d => $lab)
                            <label class="flex items-center gap-2 text-sm" wire:key="copy-target-{{ $d }}">
                                <input type="checkbox" value="{{ $d }}" wire:model="copyTargetDays"
                                       class="rounded border-gray-300 text-amber-600 shadow-sm dark:border-gray-600 dark:bg-gray-800 dark:text-amber-500">
                                <span>{{ $lab }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-white/10">
                    <x-filament::button color="gray" wire:click="closeCopyModal" outlined>Cancelar</x-filament::button>
                    <x-filament::button wire:click="executeCopyDaySchedule" color="primary">Copiar</x-filament::button>
                </div>
            </div>
        </div>
    @endif

    @if ($showModal)
        <div class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/40" wire:click.self="closeModal">
            <div class="w-full max-w-md rounded-xl bg-white dark:bg-gray-900 shadow-xl border border-gray-200 dark:border-white/10 p-6 space-y-4"
                 @click.stop>
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $editingId ? 'Editar franja' : 'Nueva franja de reparto' }}
                    </h3>
                    <button type="button" wire:click="closeModal"
                            class="rounded p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <span class="sr-only">Cerrar</span>
                        <span class="text-xl leading-none">&times;</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Día</label>
                        <select wire:model.live="formDay"
                                class="fi-input block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm">
                            @foreach (\App\Filament\Resources\DeliveryScheduleResource\Widgets\ScheduleGridEditor::orderedDays() as $d => $lab)
                                <option value="{{ $d }}">{{ $lab }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Inicio</label>
                            <select wire:model="formStart"
                                    class="fi-input block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm font-mono">
                                @foreach ($timeOptionsStart as $val => $lab)
                                    <option value="{{ $val }}">{{ $val }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Fin</label>
                            <select wire:model="formEnd"
                                    class="fi-input block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm font-mono">
                                @foreach ($timeOptionsEnd as $val => $lab)
                                    <option value="{{ $val }}">{{ $val }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tarifa (clave en grupo de precios)</label>
                        <select wire:model="formFeeKey"
                                class="fi-input block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm">
                            <option value="economico">Económico</option>
                            <option value="estandar">Estándar</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Ventana máx. del lote (minutos)</label>
                        <input type="number" wire:model="formMaxWindow" min="5" max="720"
                               class="fi-input block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-white/10">
                    <div>
                        @if ($editingId)
                            <x-filament::button color="danger" wire:click="deleteSlot({{ $editingId }})"
                                                wire:confirm="¿Eliminar esta franja?">
                                Eliminar
                            </x-filament::button>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <x-filament::button color="gray" wire:click="closeModal" outlined>
                            Cancelar
                        </x-filament::button>
                        <x-filament::button wire:click="saveSlot" color="primary">
                            Guardar
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
</div>
