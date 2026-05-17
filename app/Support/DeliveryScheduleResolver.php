<?php

namespace App\Support;

use App\Enums\FeeType;
use App\Models\DeliveryScheduleSlot;
use App\Models\Shop;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Resuelve la franja horaria activa de reparto y la caducidad del lote según el horario de la tienda.
 *
 * Cada franja es un intervalo [starts_at, ends_at] en un día de la semana (PHP: 0=domingo … 6=sábado).
 */
final class DeliveryScheduleResolver
{
    public static function activeSlotForShop(Shop $shop, ?CarbonInterface $at = null): ?DeliveryScheduleSlot
    {
        $at = $at === null ? Carbon::now() : Carbon::parse($at);

        $shop->loadMissing('deliverySchedule.slots');

        $schedule = $shop->deliverySchedule;
        if ($schedule === null) {
            return null;
        }

        $dow = (int) $at->format('w');
        $currentTime = $at->format('H:i:s');

        $candidates = $schedule->slots
            ->where('day_of_week', $dow)
            ->filter(function (DeliveryScheduleSlot $slot) use ($currentTime): bool {
                $start = self::normalizeTime((string) $slot->starts_at);
                $end = self::normalizeTime((string) $slot->ends_at);

                return strcmp($currentTime, $start) >= 0 && strcmp($currentTime, $end) <= 0;
            })
            ->sortBy(fn (DeliveryScheduleSlot $s): string => self::normalizeTime((string) $s->starts_at));

        return $candidates->first();
    }

    /**
     * Próximo inicio de franja de reparto estrictamente posterior a {@see $at}, y la fila de franja asociada.
     *
     * @return array{releaseAt: Carbon, slot: DeliveryScheduleSlot}|null
     */
    public static function nextAccumulationAnchor(Shop $shop, ?CarbonInterface $at = null): ?array
    {
        $at = $at === null ? Carbon::now() : Carbon::parse($at)->copy();

        $shop->loadMissing('deliverySchedule.slots');

        $schedule = $shop->deliverySchedule;
        if ($schedule === null) {
            return null;
        }

        /** @var Collection<int, DeliveryScheduleSlot> $slots */
        $slots = $schedule->slots;
        if ($slots->isEmpty()) {
            return null;
        }

        $bestRelease = null;
        $bestSlot = null;

        for ($dayOffset = 0; $dayOffset < 14; $dayOffset++) {
            $day = $at->copy()->addDays($dayOffset);
            $dow = (int) $day->format('w');

            foreach ($slots->where('day_of_week', $dow) as $slot) {
                $startStr = self::normalizeTime((string) $slot->starts_at);
                $candidate = Carbon::createFromFormat('Y-m-d H:i:s', $day->format('Y-m-d').' '.$startStr);
                if ($candidate <= $at) {
                    continue;
                }
                if ($bestRelease === null || $candidate < $bestRelease) {
                    $bestRelease = $candidate;
                    $bestSlot = $slot;
                }
            }
        }

        if ($bestRelease === null || ! $bestSlot instanceof DeliveryScheduleSlot) {
            return null;
        }

        return ['releaseAt' => $bestRelease, 'slot' => $bestSlot];
    }

    public static function fallbackMaxWindowMinutes(): int
    {
        return 30;
    }

    public static function computeBatchExpiresAt(Shop $shop, ?CarbonInterface $at = null): Carbon
    {
        $at = $at === null ? Carbon::now() : Carbon::parse($at)->copy();

        $slot = self::activeSlotForShop($shop, $at);

        $maxMin = $slot !== null ? (int) $slot->max_window_minutes : self::fallbackMaxWindowMinutes();
        $windowEnd = $at->copy()->addMinutes($maxMin);

        if ($slot === null) {
            return $windowEnd;
        }

        $endStr = self::normalizeTime((string) $slot->ends_at);
        $slotEnd = Carbon::createFromFormat('Y-m-d H:i:s', $at->format('Y-m-d').' '.$endStr);

        if ($slotEnd > $at && $slotEnd < $windowEnd) {
            return $slotEnd;
        }

        return $windowEnd;
    }

    public static function feeTypeFromSlot(?DeliveryScheduleSlot $slot): FeeType
    {
        $key = $slot !== null ? strtolower(trim((string) $slot->fee_key)) : 'estandar';

        return match ($key) {
            'economico' => FeeType::Economico,
            default => FeeType::Estandar,
        };
    }

    private static function normalizeTime(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '23:59:59';
        }

        if (substr_count($raw, ':') === 1) {
            $raw .= ':00';
        }

        return $raw;
    }
}
