<?php

namespace App\Filament\Resources\SettlementResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\SettlementResource;
use App\Models\Order;
use App\Models\User;
use App\Services\SettlementReportService;
use App\Services\SettlementTreasuryService;
use App\Support\SettlementPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageSettlementPeriod extends ListRecords
{
    protected static string $resource = SettlementResource::class;

    protected static string $view = 'filament.admin.manage-settlement-period';

    protected static ?string $title = 'Periodo de liquidación (por repartidor)';

    protected static ?string $navigationLabel = 'Periodo (repartidores)';

    protected static bool $shouldRegisterNavigation = false;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Repartidor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('settlement_delivered_count')
                    ->label('Pedidos entregados')
                    ->numeric()
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('settlement_repartidor_sum')
                    ->label('Suma repartidor')
                    ->money('EUR')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('settlement_empresa_sum')
                    ->label('Suma empresa')
                    ->money('EUR')
                    ->alignEnd(),
            ])
            ->defaultSort('name')
            ->filters([
                Tables\Filters\Filter::make('periodo')
                    ->label('Periodo de liquidación')
                    ->form([
                        Forms\Components\Select::make('preset')
                            ->label('Intervalo')
                            ->options([
                                SettlementPeriod::PRESET_THIS_WEEK => 'Semana en curso',
                                SettlementPeriod::PRESET_LAST_WEEK => 'Semana anterior',
                                SettlementPeriod::PRESET_RANGE => 'Rango de fechas',
                            ])
                            ->default(SettlementPeriod::PRESET_THIS_WEEK)
                            ->live(),
                        Forms\Components\DatePicker::make('from')
                            ->label('Desde')
                            ->visible(fn (Forms\Get $get): bool => $get('preset') === SettlementPeriod::PRESET_RANGE)
                            ->native(false),
                        Forms\Components\DatePicker::make('until')
                            ->label('Hasta')
                            ->visible(fn (Forms\Get $get): bool => $get('preset') === SettlementPeriod::PRESET_RANGE)
                            ->native(false),
                    ])
                    ->default([
                        'preset' => SettlementPeriod::PRESET_THIS_WEEK,
                    ])
                    ->baseQuery(function (Builder $query, array $data): void {
                        [$start, $end] = SettlementPeriod::resolveLenient(now(), $data);
                        $orderFilter = fn (Builder $q): Builder => $q->deliveredPendingSettlement($start, $end);
                        $query
                            ->whereHas('orders', $orderFilter)
                            ->withCount([
                                'orders as settlement_delivered_count' => $orderFilter,
                            ])
                            ->withSum([
                                'orders as settlement_repartidor_sum' => $orderFilter,
                            ], 'repartidor_share')
                            ->withSum([
                                'orders as settlement_empresa_sum' => $orderFilter,
                            ], 'empresa_share');
                    })
                    ->indicateUsing(function (array $state): array {
                        try {
                            [$start, $end] = SettlementPeriod::resolveLenient(now(), $state);
                        } catch (\Throwable) {
                            return [];
                        }

                        return [
                            Tables\Filters\Indicator::make(
                                'Liquidación: '.$start->format('d/m/Y').' — '.$end->format('d/m/Y')
                            ),
                        ];
                    }),
            ], layout: Tables\Enums\FiltersLayout::AboveContent)
            ->persistFiltersInSession()
            ->filtersFormColumns(3)
            ->paginated([25, 50, 100])
            ->recordUrl(null)
            ->actions([
                Tables\Actions\Action::make('liquidar_repartidor')
                    ->label('Liquidar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Liquidar repartidor')
                    ->modalDescription(function (User $record): string {
                        try {
                            [$start, $end] = SettlementPeriod::resolve(now(), $this->periodFilterState());
                        } catch (InvalidArgumentException $e) {
                            return $e->getMessage();
                        }
                        $count = Order::query()
                            ->deliveredPendingSettlement($start, $end)
                            ->where('driver_id', $record->id)
                            ->count();
                        if ($count === 0) {
                            return 'No hay pedidos pendientes de liquidar para este repartidor en el periodo elegido.';
                        }

                        return "Se registrará la liquidación de {$count} pedido(s) de {$record->name} "
                            .'con entrega entre '.$start->format('d/m/Y H:i').' y '.$end->format('d/m/Y H:i')
                            .'. Podrá descargar recibo y el repartidor confirmará la recepción en su panel.';
                    })
                    ->modalSubmitActionLabel('Sí, liquidar')
                    ->visible(function (User $record): bool {
                        try {
                            [$start, $end] = SettlementPeriod::resolve(now(), $this->periodFilterState());
                        } catch (\Throwable) {
                            return false;
                        }

                        return Order::query()
                            ->deliveredPendingSettlement($start, $end)
                            ->where('driver_id', $record->id)
                            ->exists();
                    })
                    ->action(function (User $record): void {
                        try {
                            [$start, $end] = SettlementPeriod::resolve(now(), $this->periodFilterState());
                        } catch (InvalidArgumentException $e) {
                            Notification::make()
                                ->title($e->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        /** @var SettlementReportService $service */
                        $service = app(SettlementReportService::class);

                        try {
                            $settlement = $service->closeSettlementForDriver($start, $end, $record);
                        } catch (InvalidArgumentException $e) {
                            Notification::make()
                                ->title($e->getMessage())
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Liquidación '.$settlement->reference.' registrada ('.$settlement->orders()->count().' pedidos).')
                            ->success()
                            ->send();

                        $this->resetTable();
                    }),
            ])
            ->bulkActions([]);
    }

    protected function getTableQuery(): ?Builder
    {
        return User::query()->where('role', UserRole::Driver);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('historial')
                ->label('Historial')
                ->icon('heroicon-o-archive-box')
                ->url(SettlementResource::getUrl('index'))
                ->color('gray'),
            Actions\Action::make('export_excel')
                ->label('Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (): ?\Symfony\Component\HttpFoundation\StreamedResponse {
                    try {
                        [$start, $end] = SettlementPeriod::resolve(now(), $this->periodFilterState());
                    } catch (InvalidArgumentException $e) {
                        Notification::make()
                            ->title($e->getMessage())
                            ->danger()
                            ->send();

                        return null;
                    }

                    /** @var SettlementReportService $service */
                    $service = app(SettlementReportService::class);
                    $contents = $service->xlsxContents($start, $end);
                    $name = $service->xlsxFilename($start, $end);

                    return response()->streamDownload(
                        static function () use ($contents): void {
                            echo $contents;
                        },
                        $name,
                        [
                            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ]
                    );
                }),
            Actions\Action::make('export_pdf')
                ->label('PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(function (): ?StreamedResponse {
                    try {
                        [$start, $end] = SettlementPeriod::resolve(now(), $this->periodFilterState());
                    } catch (InvalidArgumentException $e) {
                        Notification::make()
                            ->title($e->getMessage())
                            ->danger()
                            ->send();

                        return null;
                    }

                    /** @var SettlementReportService $service */
                    $service = app(SettlementReportService::class);
                    $rows = $service->rows($start, $end);

                    $filename = 'liquidacion_'.$start->format('Y-m-d').'_'.$end->format('Y-m-d').'.pdf';

                    $pdf = Pdf::loadView('filament.admin.settlement-report', [
                        'rows' => $rows,
                        'start' => $start,
                        'end' => $end,
                        'reference' => null,
                        'driverLine' => null,
                        'ackLine' => null,
                    ]);

                    return response()->streamDownload(
                        function () use ($pdf): void {
                            echo $pdf->output();
                        },
                        $filename,
                        [
                            'Content-Type' => 'application/pdf',
                        ]
                    );
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function periodFilterState(): array
    {
        $raw = $this->getTableFilterState('periodo');

        return array_merge(
            ['preset' => SettlementPeriod::PRESET_THIS_WEEK],
            is_array($raw) ? $raw : [],
        );
    }

    /**
     * @return array{gross_display: string, shop_fund_display: string, base_display: string}
     */
    public function getTreasurySummary(): array
    {
        [$start, $end] = SettlementPeriod::resolveLenient(now(), $this->periodFilterState());

        return app(SettlementTreasuryService::class)->summaryForDeliveryWindow($start, $end);
    }
}
