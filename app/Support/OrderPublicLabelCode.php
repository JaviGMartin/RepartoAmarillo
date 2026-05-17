<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderPublicCodeSequence;
use App\Models\Shop;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Código único para etiqueta y reparto: SLUG + AA + SS + D + HHHH
 * (slug tienda en mayúsculas, año ISO 2 dígitos, semana ISO 2 dígitos, letra día L/M/X/J/V/S/D, contador hex 0000–FFFF por hub;
 * el contador se reinicia al cambiar la semana ISO, SS).
 */
final class OrderPublicLabelCode
{
    private const MAX_SERIAL = 0xFFFF;

    /**
     * Letra del día (ISO 8601: 1=lunes … 7=domingo). X = miércoles.
     */
    public static function isoWeekdayLetter(int $isoWeekday): string
    {
        return match ($isoWeekday) {
            1 => 'L',
            2 => 'M',
            3 => 'X',
            4 => 'J',
            5 => 'V',
            6 => 'S',
            7 => 'D',
            default => throw new DomainException('Día ISO fuera de rango: '.$isoWeekday),
        };
    }

    /**
     * Genera y reserva el siguiente código para el pedido (debe llamarse en creating con shop/hub ya resolubles).
     */
    public static function assign(Order $order, ?CarbonInterface $at = null): string
    {
        if (filled($order->public_label_code)) {
            return (string) $order->public_label_code;
        }

        $at ??= now();
        $order->loadMissing('shop');

        $shop = $order->shop;
        if (! $shop instanceof Shop) {
            $shop = $order->shop_id ? Shop::query()->find($order->shop_id) : null;
        }
        if ($shop === null) {
            throw new DomainException('No se puede generar el código público sin tienda.');
        }

        $hubId = $order->hub_id ?? $shop->hub_id;
        if ($hubId === null) {
            throw new DomainException('No se puede generar el código público sin núcleo (hub).');
        }

        $slugPart = self::normalizeSlugPart($shop);
        $carbon = \Illuminate\Support\Carbon::parse($at->format('Y-m-d H:i:s.u'), config('app.timezone'));
        $isoYear = (int) $carbon->isoWeekYear;
        $isoWeek = (int) $carbon->isoWeek;
        $weekdayIso = (int) $carbon->dayOfWeekIso;
        $yy = str_pad((string) ($isoYear % 100), 2, '0', STR_PAD_LEFT);
        $ww = str_pad((string) $isoWeek, 2, '0', STR_PAD_LEFT);
        $letter = self::isoWeekdayLetter($weekdayIso);

        $serial = self::nextSerialLocked($hubId, $isoYear, $isoWeek);
        $hex = str_pad(strtoupper(dechex($serial)), 4, '0', STR_PAD_LEFT);

        $code = $slugPart.$yy.$ww.$letter.$hex;

        if (strlen($code) > 72) {
            throw new DomainException('El slug de la tienda es demasiado largo para componer la etiqueta (máx. aprox. 55 caracteres alfanuméricos).');
        }

        return $code;
    }

    public static function normalizeSlugPart(Shop $shop): string
    {
        $raw = mb_strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) $shop->slug), 'UTF-8');
        if ($raw === '') {
            $raw = 'T'.$shop->getKey();
        }

        return $raw;
    }

    private static function nextSerialLocked(int $hubId, int $isoWeekYear, int $isoWeek): int
    {
        return (int) DB::transaction(function () use ($hubId, $isoWeekYear, $isoWeek): int {
            $sequence = OrderPublicCodeSequence::query()
                ->where('hub_id', $hubId)
                ->where('iso_week_year', $isoWeekYear)
                ->where('iso_week', $isoWeek)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                try {
                    OrderPublicCodeSequence::query()->create([
                        'hub_id' => $hubId,
                        'iso_week_year' => $isoWeekYear,
                        'iso_week' => $isoWeek,
                        'next_serial' => 0,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Otro proceso insertó la misma fila.
                }

                $sequence = OrderPublicCodeSequence::query()
                    ->where('hub_id', $hubId)
                    ->where('iso_week_year', $isoWeekYear)
                    ->where('iso_week', $isoWeek)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $current = (int) $sequence->next_serial;
            if ($current > self::MAX_SERIAL) {
                throw new DomainException(
                    'Se ha alcanzado el límite de pedidos de la semana para este núcleo (FFFF). Contacte con administración.'
                );
            }

            $sequence->update(['next_serial' => $current + 1]);

            return $current;
        }, 3);
    }
}
