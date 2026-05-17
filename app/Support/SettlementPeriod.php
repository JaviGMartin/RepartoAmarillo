<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class SettlementPeriod
{
    public const PRESET_THIS_WEEK = 'this_week';

    public const PRESET_LAST_WEEK = 'last_week';

    public const PRESET_RANGE = 'range';

    /**
     * @param  array<string, mixed>  $filterState  Estado del filtro de tabla Filament (periodo)
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolve(CarbonInterface $now, array $filterState): array
    {
        $preset = $filterState['preset'] ?? self::PRESET_THIS_WEEK;

        return match ($preset) {
            self::PRESET_THIS_WEEK => self::thisWeek($now),
            self::PRESET_LAST_WEEK => self::lastWeek($now),
            self::PRESET_RANGE => self::customRange($filterState),
            default => self::thisWeek($now),
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function thisWeek(CarbonInterface $now): array
    {
        $start = Carbon::parse($now)->locale(app()->getLocale())->startOfWeek(Carbon::MONDAY)->startOfDay();
        $end = Carbon::parse($now)->locale(app()->getLocale())->endOfWeek(Carbon::SUNDAY)->endOfDay();

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function lastWeek(CarbonInterface $now): array
    {
        $ref = Carbon::parse($now)->subWeek();

        return self::thisWeek($ref);
    }

    /**
     * @param  array<string, mixed>  $filterState
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function customRange(array $filterState): array
    {
        $from = $filterState['from'] ?? null;
        $until = $filterState['until'] ?? null;

        if ($from === null || $until === null || $from === '' || $until === '') {
            throw new InvalidArgumentException('Selecciona fecha de inicio y fin para el rango personalizado.');
        }

        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($until)->endOfDay();

        if ($start->greaterThan($end)) {
            throw new InvalidArgumentException('La fecha de inicio no puede ser posterior a la fecha de fin.');
        }

        return [$start, $end];
    }

    /**
     * Misma lógica que {@see resolve}, pero sin romper la tabla si el rango personalizado está incompleto.
     *
     * @param  array<string, mixed>  $filterState
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolveLenient(CarbonInterface $now, array $filterState): array
    {
        try {
            return self::resolve($now, $filterState);
        } catch (InvalidArgumentException) {
            return self::thisWeek($now);
        }
    }
}
