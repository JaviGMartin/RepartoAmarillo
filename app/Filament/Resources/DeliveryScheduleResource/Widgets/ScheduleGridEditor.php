<?php

namespace App\Filament\Resources\DeliveryScheduleResource\Widgets;

use App\Models\DeliveryScheduleSlot;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ScheduleGridEditor extends Widget
{
    protected static string $view = 'filament.resources.delivery-schedule-resource.widgets.schedule-grid-editor';

    protected static bool $isDiscovered = false;

    /**
     * Sin lazy: mismo request que la pagina de edicion; evita rejilla vacia por hidratacion.
     */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public ?Model $record = null;

    public bool $showModal = false;

    public ?int $editingId = null;

    public int $formDay = 1;

    public string $formStart = '09:00';

    public string $formEnd = '10:00';

    public string $formFeeKey = 'estandar';

    public int $formMaxWindow = 30;

    public bool $showCopyModal = false;

    public int $copySourceDay = 1;

    /** @var array<int|string> */
    public array $copyTargetDays = [];

    /** @return array<int, string> Lunes … domingo (índice PHP w: 1–6, 0) */
    public static function orderedDays(): array
    {
        return [
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mié',
            4 => 'Jue',
            5 => 'Vie',
            6 => 'Sáb',
            0 => 'Dom',
        ];
    }

    /** @return array<int, int> Orden de columnas Lunes → domingo */
    public static function dayColumnOrder(): array
    {
        return [1, 2, 3, 4, 5, 6, 0];
    }

    public static function tenMinuteSelectOptions(bool $forEndTime = false): array
    {
        $opts = [];
        for ($i = 0; $i < 144; $i++) {
            $h = intdiv($i, 6);
            $m = ($i % 6) * 10;
            $label = sprintf('%02d:%02d', $h, $m);
            $opts[$label] = $label;
        }

        if ($forEndTime) {
            $opts['23:59'] = '23:59';
        }

        return $opts;
    }

    /**
     * H:i fiable desde time/datetime de BD (evita substr truncado con fecha o microsegundos).
     */
    public static function extractHiForGrid(?string $raw): string
    {
        if ($raw === null || $raw === '') {
            return '00:00';
        }

        $raw = trim($raw);
        if (str_contains($raw, ' ')) {
            $raw = trim((string) strrchr($raw, ' '));
        }

        if (preg_match('/^(\d{1,2}):(\d{2})/', $raw, $m)) {
            $h = max(0, min(23, (int) $m[1]));
            $i = max(0, min(59, (int) $m[2]));

            return sprintf('%02d:%02d', $h, $i);
        }

        return '00:00';
    }

    /**
     * Primera fila del intervalo (cada fila = 10 min).
     */
    public static function startHiToInclusiveStartStep(string $startHi): int
    {
        $startHi = strlen($startHi) === 5 ? $startHi.':00' : substr($startHi, 0, 8);
        [$h, $m] = array_map('intval', explode(':', $startHi));

        return intdiv($h * 60 + $m, 10);
    }

    /**
     * Última fila incluida según ends_at almacenado (14:40 → fila que termina a las 14:40).
     */
    public static function endHiToInclusiveEndStep(string $endHi): int
    {
        $endHi = trim($endHi);
        if ($endHi === '23:59') {
            return 143;
        }

        $endHi = strlen($endHi) === 5 ? $endHi.':00' : substr($endHi, 0, 8);
        [$h, $m] = array_map('intval', explode(':', $endHi));
        $totalMin = $h * 60 + $m;

        return max(0, intdiv($totalMin, 10) - 1);
    }

    /**
     * @return array{0: string, 1: string} [H:i inicio, H:i fin | 23:59]
     */
    public static function inclusiveStepsToStartEndHi(int $stepLo, int $stepHi): array
    {
        $stepLo = max(0, min(143, $stepLo));
        $stepHi = max(0, min(143, $stepHi));
        if ($stepLo > $stepHi) {
            [$stepLo, $stepHi] = [$stepHi, $stepLo];
        }

        $startMin = $stepLo * 10;
        $endBoundaryMin = ($stepHi + 1) * 10;

        $startHi = sprintf('%02d:%02d', intdiv($startMin, 60), $startMin % 60);

        if ($endBoundaryMin >= 24 * 60) {
            return [$startHi, '23:59'];
        }

        $endHi = sprintf('%02d:%02d', intdiv($endBoundaryMin, 60), $endBoundaryMin % 60);

        return [$startHi, $endHi];
    }

    public function getSlots(): Collection
    {
        if ($this->record === null) {
            return collect();
        }

        return DeliveryScheduleSlot::query()
            ->where('delivery_schedule_id', $this->record->getKey())
            ->orderBy('day_of_week')
            ->orderBy('starts_at')
            ->get();
    }

    public function slotsForDay(int $dow): Collection
    {
        return $this->getSlots()->where('day_of_week', $dow)->values();
    }

    public function openCreate(?int $dow = null): void
    {
        $this->editingId = null;
        $this->formDay = $dow ?? 1;
        $this->formStart = '09:00';
        $this->formEnd = '10:00';
        $this->formFeeKey = 'estandar';
        $this->formMaxWindow = 30;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $slot = DeliveryScheduleSlot::query()->find($id);
        if ($slot === null || (int) $slot->delivery_schedule_id !== (int) $this->record?->getKey()) {
            return;
        }

        $this->editingId = $slot->id;
        $this->formDay = (int) $slot->day_of_week;
        $this->formStart = $this->normalizeToHi((string) $slot->starts_at);
        $this->formEnd = $this->normalizeToHi((string) $slot->ends_at);
        $this->formFeeKey = (string) $slot->fee_key;
        $this->formMaxWindow = (int) $slot->max_window_minutes;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
    }

    public function saveSlot(): void
    {
        if ($this->record === null) {
            return;
        }

        if (! $this->validateTenMinuteAligned($this->formStart) || ! $this->validateEndTime($this->formEnd)) {
            Notification::make()
                ->title('Horarios no válidos')
                ->body('El inicio debe ir en pasos de 10 minutos. El fin puede ser 23:59 o también en pasos de 10 minutos.')
                ->danger()
                ->send();

            return;
        }

        $startS = $this->toHms($this->formStart);
        $endS = $this->toHms($this->formEnd);

        if (strcmp($startS, $endS) >= 0) {
            Notification::make()
                ->title('Intervalo no válido')
                ->body('La hora de fin debe ser posterior a la de inicio (mismo día).')
                ->danger()
                ->send();

            return;
        }

        if ($this->slotOverlaps((int) $this->record->getKey(), $this->formDay, $startS, $endS, $this->editingId)) {
            Notification::make()
                ->title('Solapamiento')
                ->body('Ya existe otra franja ese día que se cruza con este horario.')
                ->danger()
                ->send();

            return;
        }

        if ($this->editingId !== null) {
            $slot = DeliveryScheduleSlot::query()->find($this->editingId);
            if ($slot === null || (int) $slot->delivery_schedule_id !== (int) $this->record->getKey()) {
                return;
            }
            $slot->forceFill([
                'day_of_week' => $this->formDay,
                'starts_at' => $startS,
                'ends_at' => $endS,
                'fee_key' => $this->formFeeKey,
                'max_window_minutes' => $this->formMaxWindow,
            ])->save();
        } else {
            DeliveryScheduleSlot::query()->create([
                'delivery_schedule_id' => $this->record->getKey(),
                'day_of_week' => $this->formDay,
                'starts_at' => $startS,
                'ends_at' => $endS,
                'fee_key' => $this->formFeeKey,
                'max_window_minutes' => $this->formMaxWindow,
            ]);
        }

        $this->record->refresh();

        Notification::make()
            ->title('Franja guardada')
            ->success()
            ->send();

        $this->closeModal();
    }

    public function deleteSlot(int $id): void
    {
        if ($this->record === null) {
            return;
        }

        $slot = DeliveryScheduleSlot::query()->find($id);
        if ($slot !== null && (int) $slot->delivery_schedule_id === (int) $this->record->getKey()) {
            $slot->delete();
            $this->record->refresh();
            Notification::make()->title('Franja eliminada')->success()->send();
        }

        $this->closeModal();
    }

    public function createRangeFromSteps(int $dow, int $stepA, int $stepB): void
    {
        if ($this->record === null) {
            return;
        }

        $dow = $this->normalizeDow($dow);
        [$startHi, $endHi] = self::inclusiveStepsToStartEndHi($stepA, $stepB);

        $startS = $this->toHms($startHi);
        $endS = $this->toHms($endHi);

        if (strcmp($startS, $endS) >= 0) {
            return;
        }

        if ($this->slotOverlaps((int) $this->record->getKey(), $dow, $startS, $endS, null)) {
            Notification::make()
                ->title('Solapamiento')
                ->body('Ese tramo toca otra franja del mismo día. Ajuste el intervalo.')
                ->warning()
                ->send();

            return;
        }

        DeliveryScheduleSlot::query()->create([
            'delivery_schedule_id' => $this->record->getKey(),
            'day_of_week' => $dow,
            'starts_at' => $startS,
            'ends_at' => $endS,
            'fee_key' => 'estandar',
            'max_window_minutes' => 30,
        ]);

        $this->record->refresh();

        Notification::make()
            ->title('Franja creada')
            ->body('Pulse el bloque para tarifa, ventana del lote o borrar.')
            ->success()
            ->send();
    }

    public function updateSlotInclusiveSteps(int $slotId, int $inclusiveStartStep, int $inclusiveEndStep): void
    {
        if ($this->record === null) {
            return;
        }

        $slot = DeliveryScheduleSlot::query()->find($slotId);
        if ($slot === null || (int) $slot->delivery_schedule_id !== (int) $this->record->getKey()) {
            return;
        }

        $inclusiveStartStep = max(0, min(143, $inclusiveStartStep));
        $inclusiveEndStep = max(0, min(143, $inclusiveEndStep));
        if ($inclusiveStartStep > $inclusiveEndStep) {
            [$inclusiveStartStep, $inclusiveEndStep] = [$inclusiveEndStep, $inclusiveStartStep];
        }

        [$startHi, $endHi] = self::inclusiveStepsToStartEndHi($inclusiveStartStep, $inclusiveEndStep);
        $startS = $this->toHms($startHi);
        $endS = $this->toHms($endHi);

        if (strcmp($startS, $endS) >= 0) {
            Notification::make()->title('Intervalo demasiado corto')->warning()->send();

            return;
        }

        if ($this->slotOverlaps((int) $this->record->getKey(), (int) $slot->day_of_week, $startS, $endS, $slotId)) {
            Notification::make()
                ->title('Solapamiento')
                ->body('No se puede redimensionar: choca con otra franja.')
                ->warning()
                ->send();

            return;
        }

        $slot->forceFill([
            'starts_at' => $startS,
            'ends_at' => $endS,
        ])->save();

        $this->record->refresh();
    }

    public function openCopyDayModal(): void
    {
        $this->copySourceDay = 1;
        $this->copyTargetDays = [];
        $this->showCopyModal = true;
    }

    public function closeCopyModal(): void
    {
        $this->showCopyModal = false;
    }

    public function executeCopyDaySchedule(): void
    {
        if ($this->record === null) {
            return;
        }

        $source = $this->normalizeDow((int) $this->copySourceDay);
        $targets = array_values(array_unique(array_map('intval', $this->copyTargetDays)));
        $targets = array_values(array_filter($targets, fn (int $d): bool => $d !== $source));

        if ($targets === []) {
            Notification::make()
                ->title('Seleccione días destino')
                ->warning()
                ->send();

            return;
        }

        $templates = DeliveryScheduleSlot::query()
            ->where('delivery_schedule_id', $this->record->getKey())
            ->where('day_of_week', $source)
            ->orderBy('starts_at')
            ->get();

        if ($templates->isEmpty()) {
            Notification::make()
                ->title('Sin franjas de origen')
                ->body(self::orderedDays()[$source].' no tiene intervalos para copiar.')
                ->warning()
                ->send();

            return;
        }

        foreach ($targets as $dow) {
            $dow = $this->normalizeDow($dow);
            DeliveryScheduleSlot::query()
                ->where('delivery_schedule_id', $this->record->getKey())
                ->where('day_of_week', $dow)
                ->delete();

            foreach ($templates as $t) {
                DeliveryScheduleSlot::query()->create([
                    'delivery_schedule_id' => $this->record->getKey(),
                    'day_of_week' => $dow,
                    'starts_at' => $t->starts_at,
                    'ends_at' => $t->ends_at,
                    'fee_key' => $t->fee_key,
                    'max_window_minutes' => $t->max_window_minutes,
                ]);
            }
        }

        $this->record->refresh();
        $this->showCopyModal = false;

        Notification::make()
            ->title('Horario copiado')
            ->body(count($targets).' día(s) actualizado(s) con las franjas de '.self::orderedDays()[$source].'.')
            ->success()
            ->send();
    }

    private function normalizeDow(int $dow): int
    {
        $dow = $dow % 7;
        if ($dow < 0) {
            $dow += 7;
        }

        return $dow;
    }

    public static function timeToStep(string $time): float
    {
        $time = trim($time);
        if (strlen($time) === 5) {
            $time .= ':00';
        }

        $parts = explode(':', substr($time, 0, 8));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $sec = (int) ($parts[2] ?? 0);

        return ($h * 3600 + $m * 60 + $sec) / 600;
    }

    /**
     * Paso vertical inferior del bloque (compatible con filas de 10 min).
     * Para 23:59 usa 144 (fin del día en la cuadrícula).
     */
    public static function visualEndStepForSlot(string $endsAt): float
    {
        $hi = self::extractHiForGrid($endsAt);
        if (str_starts_with($hi, '23:59')) {
            return 144.0;
        }

        return self::timeToStep($hi);
    }

    private function normalizeToHi(string $time): string
    {
        $time = substr(trim($time), 0, 8);
        $parts = explode(':', $time);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);

        return sprintf('%02d:%02d', $h, $m);
    }

    private function toHms(string $hi): string
    {
        if (strlen($hi) === 5) {
            return $hi.':00';
        }

        return strlen($hi) === 8 ? $hi : $hi.':00';
    }

    private function validateEndTime(string $hi): bool
    {
        if ($hi === '23:59') {
            return true;
        }

        return $this->validateTenMinuteAligned($hi);
    }

    private function validateTenMinuteAligned(string $hi): bool
    {
        if (! preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $hi, $m)) {
            return false;
        }

        return ((int) $m[2]) % 10 === 0;
    }

    /**
     * Segundos desde medianoche (0–86399). Acepta H:i o H:i:s; preserva segundos para comparaciones de intervalo.
     */
    private function timeToSecondsSinceMidnight(string $hms): int
    {
        $hms = trim($hms);
        if ($hms === '') {
            return 0;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+(\d{1,2}:\d{2}(?::\d{2})?)/', $hms, $m)) {
            $hms = $m[1];
        } elseif (str_contains($hms, ' ')) {
            $hms = trim(substr($hms, (int) strrpos($hms, ' ') + 1));
        }

        if (substr_count($hms, ':') === 1) {
            $hms .= ':00';
        }

        $parts = explode(':', $hms, 4);
        $h = max(0, min(23, (int) ($parts[0] ?? 0)));
        $m = max(0, min(59, (int) ($parts[1] ?? 0)));
        $s = max(0, min(59, (int) ($parts[2] ?? 0)));

        return $h * 3600 + $m * 60 + $s;
    }

    private function slotOverlaps(int $scheduleId, int $dow, string $start, string $end, ?int $ignoreId): bool
    {
        $s1 = $this->timeToSecondsSinceMidnight($start);
        $e1 = $this->timeToSecondsSinceMidnight($end);

        $q = DeliveryScheduleSlot::query()
            ->where('delivery_schedule_id', $scheduleId)
            ->where('day_of_week', $dow);

        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }

        foreach ($q->get() as $other) {
            $s2 = $this->timeToSecondsSinceMidnight((string) $other->starts_at);
            $e2 = $this->timeToSecondsSinceMidnight((string) $other->ends_at);
            if ($s1 < $e2 && $e1 > $s2) {
                return true;
            }
        }

        return false;
    }
}
