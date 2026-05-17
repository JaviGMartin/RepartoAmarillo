<?php

namespace App\Filament\Resources\SettlementResource\Pages;

use App\Filament\Resources\SettlementResource;
use App\Models\Settlement;
use App\Services\SettlementReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewSettlement extends ViewRecord
{
    protected static string $resource = SettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_excel')
                ->label('Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (): ?\Symfony\Component\HttpFoundation\StreamedResponse {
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
                ->action(function (): ?StreamedResponse {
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
