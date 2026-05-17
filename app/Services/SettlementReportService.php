<?php

namespace App\Services;

use App\Enums\SettlementStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Settlement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

final class SettlementReportService
{
    private const PG_SETTLEMENT_REFERENCE_LOCK_KEY = 501_009_227;

    /**
     * @return Builder<User>
     */
    public function driversQuery(CarbonInterface $start, CarbonInterface $end): Builder
    {
        $orderFilter = fn (Builder $q): Builder => $q->deliveredPendingSettlement($start, $end);

        return User::query()
            ->where('role', UserRole::Driver)
            ->whereHas('orders', $orderFilter)
            ->withCount([
                'orders as settlement_delivered_count' => $orderFilter,
            ])
            ->withSum([
                'orders as settlement_repartidor_sum' => $orderFilter,
            ], 'repartidor_share')
            ->withSum([
                'orders as settlement_empresa_sum' => $orderFilter,
            ], 'empresa_share')
            ->orderBy('name');
    }

    /**
     * @return list<array{name: string, delivered: int, repartidor: float|int|string|null, empresa: float|int|string|null}>
     */
    public function rows(CarbonInterface $start, CarbonInterface $end): array
    {
        $out = [];
        foreach ($this->driversQuery($start, $end)->get() as $user) {
            $out[] = [
                'name' => self::scrubUtf8($user->name),
                'delivered' => (int) $user->settlement_delivered_count,
                'repartidor' => $user->settlement_repartidor_sum,
                'empresa' => $user->settlement_empresa_sum,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{name: string, delivered: int, repartidor: float, empresa: float}>
     */
    public function rowsForSettlement(Settlement $settlement): array
    {
        $settlement->load(['orders.driver']);

        $grouped = $settlement->orders->groupBy('driver_id');
        $rows = [];

        foreach ($grouped as $orders) {
            /** @var \Illuminate\Support\Collection<int, Order> $orders */
            $first = $orders->first();
            $driver = $first?->driver;
            $rows[] = [
                'name' => self::scrubUtf8($driver?->name),
                'delivered' => $orders->count(),
                'repartidor' => round((float) $orders->sum('repartidor_share'), 2),
                'empresa' => round((float) $orders->sum('empresa_share'), 2),
            ];
        }

        usort($rows, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * Texto seguro para PDF / JSON (PostgreSQL u orígenes pueden traer bytes no UTF-8).
     */
    public static function scrubUtf8(?string $value, string $fallback = '—'): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);

        return ($clean !== false && $clean !== '') ? $clean : $fallback;
    }

    public function xlsxContents(CarbonInterface $start, CarbonInterface $end): string
    {
        return $this->xlsxFromRows($this->rows($start, $end));
    }

    public function xlsxContentsForSettlement(Settlement $settlement): string
    {
        return $this->xlsxFromRows($this->rowsForSettlement($settlement));
    }

    /**
     * @param  list<array{name: string, delivered: int, repartidor: float|int|string|null, empresa: float|int|string|null}>  $rows
     */
    public function xlsxFromRows(array $rows): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ra_liq_');
        if ($tmp === false) {
            throw new InvalidArgumentException('No se pudo crear un archivo temporal para el Excel.');
        }

        try {
            $writer = new Writer;
            $writer->openToFile($tmp);

            $headerStyle = (new Style)->setFontBold();
            $writer->addRow(Row::fromValues(['Repartidor', 'Pedidos entregados', 'Total repartidor (€)', 'Total empresa (€)'], $headerStyle));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues([
                    $row['name'],
                    $row['delivered'],
                    $this->moneyNumber($row['repartidor']),
                    $this->moneyNumber($row['empresa']),
                ]));
            }

            $writer->close();

            $contents = file_get_contents($tmp);
            if ($contents === false) {
                throw new InvalidArgumentException('No se pudo leer el Excel generado.');
            }

            return $contents;
        } finally {
            @unlink($tmp);
        }
    }

    public function xlsxFilename(CarbonInterface $start, CarbonInterface $end): string
    {
        $a = Carbon::parse($start)->format('Y-m-d');
        $b = Carbon::parse($end)->format('Y-m-d');

        return "liquidacion_{$a}_{$b}.xlsx";
    }

    public function xlsxFilenameForSettlement(Settlement $settlement): string
    {
        return 'liquidacion_'.$settlement->reference.'.xlsx';
    }

    private function moneyNumber(float|int|string|null $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return round((float) $value, 2);
    }

    /**
     * Número secuencial para REF-xxxxx. En PostgreSQL no se puede usar COUNT con FOR UPDATE;
     * se usa un advisory lock transaccional para serializar concurrentes.
     */
    private function nextSettlementSequenceNumber(): int
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::selectOne('SELECT pg_advisory_xact_lock(?)', [self::PG_SETTLEMENT_REFERENCE_LOCK_KEY]);
        } else {
            Settlement::query()->orderByDesc('id')->limit(1)->lockForUpdate()->first();
        }

        return Settlement::query()->count() + 1;
    }

    /**
     * Cierra la liquidación para un repartidor: crea {@see Settlement}, vincula sus pedidos del periodo y marca settled_at.
     *
     * @throws InvalidArgumentException
     */
    public function closeSettlementForDriver(CarbonInterface $start, CarbonInterface $end, User $driver): Settlement
    {
        if ($driver->role !== UserRole::Driver) {
            throw new InvalidArgumentException('Solo se puede liquidar pedidos asignados a un repartidor.');
        }

        $startDate = Carbon::parse($start)->toDateString();
        $endDate = Carbon::parse($end)->toDateString();

        return DB::transaction(function () use ($start, $end, $startDate, $endDate, $driver): Settlement {
            $pending = Order::query()
                ->deliveredPendingSettlement($start, $end)
                ->where('driver_id', $driver->id);

            if (! (clone $pending)->exists()) {
                throw new InvalidArgumentException('No hay pedidos pendientes de liquidar para este repartidor en el periodo seleccionado.');
            }

            $sums = (clone $pending)
                ->selectRaw('COALESCE(SUM(repartidor_share), 0) as driver_sum, COALESCE(SUM(empresa_share), 0) as company_sum')
                ->first();

            $driverTotal = number_format((float) ($sums->driver_sum ?? 0), 2, '.', '');
            $companyTotal = number_format((float) ($sums->company_sum ?? 0), 2, '.', '');
            $totalAmount = bcadd($driverTotal, $companyTotal, 2);

            $nextNum = $this->nextSettlementSequenceNumber();
            $reference = 'REF-'.str_pad((string) $nextNum, 5, '0', STR_PAD_LEFT);

            $settlement = Settlement::create([
                'reference' => $reference,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_amount' => $totalAmount,
                'driver_total' => $driverTotal,
                'company_total' => $companyTotal,
                'status' => SettlementStatus::Pending,
                'notes' => null,
                'driver_id' => $driver->id,
            ]);

            $pending->update([
                'settlement_id' => $settlement->id,
                'settled_at' => now(),
            ]);

            return $settlement->fresh();
        });
    }
}
