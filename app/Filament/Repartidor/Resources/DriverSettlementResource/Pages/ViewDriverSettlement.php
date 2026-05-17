<?php

namespace App\Filament\Repartidor\Resources\DriverSettlementResource\Pages;

use App\Filament\Repartidor\Resources\DriverSettlementResource;
use App\Models\Settlement;
use App\Services\SettlementReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewDriverSettlement extends ViewRecord
{
    protected static string $resource = DriverSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('confirmar_recepcion')
                ->label('Confirmo la recepción del importe')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Confirmar recepción')
                ->modalDescription('Confirma que ha recibido el importe indicado en esta liquidación. Quedará registrado con su usuario y la fecha.')
                ->visible(fn (): bool => $this->getRecord()->acknowledged_at === null)
                ->action(function (): void {
                    /** @var Settlement $record */
                    $record = $this->getRecord();
                    $record->update([
                        'acknowledged_at' => now(),
                        'acknowledged_by_user_id' => auth()->id(),
                    ]);
                    $record->refresh();
                    Notification::make()
                        ->title('Recepción confirmada.')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('export_excel')
                ->label('Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (): ?StreamedResponse {
                    /** @var Settlement $record */
                    $record = $this->getRecord();
                    /** @var SettlementReportService $service */
                    $service = app(SettlementReportService::class);
                    $contents = $service->xlsxContentsForSettlement($record);

                    return response()->streamDownload(
                        static function () use ($contents): void {
                            echo $contents;
                        },
                        $service->xlsxFilenameForSettlement($record),
                        [
                            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ]
                    );
                }),
            Actions\Action::make('export_pdf')
                ->label('PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(function (): StreamedResponse {
                    /** @var Settlement $record */
                    $record = $this->getRecord()->load(['driver']);
                    /** @var SettlementReportService $service */
                    $service = app(SettlementReportService::class);
                    $rows = $service->rowsForSettlement($record);
                    $start = Carbon::parse($record->start_date)->startOfDay();
                    $end = Carbon::parse($record->end_date)->endOfDay();

                    $pdf = Pdf::loadView('filament.admin.settlement-report', [
                        'rows' => $rows,
                        'start' => $start,
                        'end' => $end,
                        'reference' => SettlementReportService::scrubUtf8($record->reference, ''),
                        'driverLine' => $record->driver?->name,
                        'ackLine' => $record->acknowledged_at?->format('d/m/Y H:i'),
                    ]);

                    return response()->streamDownload(
                        function () use ($pdf): void {
                            echo $pdf->output();
                        },
                        'liquidacion_'.$record->reference.'.pdf',
                        [
                            'Content-Type' => 'application/pdf',
                        ]
                    );
                }),
        ];
    }
}
