<?php

namespace App\Filament\Resources\ShopSettlementResource\RelationManagers;

use App\Enums\ShopSessionStatus;
use App\Filament\Resources\ShopSettlementResource;
use App\Models\ShopSession;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShopSessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'shopSessions';

    protected static ?string $title = 'Sesiones cerradas (liquidación por sesión)';

    protected static ?string $recordTitleAttribute = 'id';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Sesión')
                    ->sortable(),
                Tables\Columns\TextColumn::make('settlement_status')
                    ->label('Estado')
                    ->badge()
                    ->getStateUsing(fn (ShopSession $record): string => $record->shopSettlementUiState())
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pendiente con tienda',
                        'settled' => 'Liquidado con tienda',
                        default => 'Sin cobros en calle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'settled' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Apertura')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('closed_at')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('admin_settled_at')
                    ->label('Liquidado en admin')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('openedBy.name')
                    ->label('Abierta por')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('closedBy.name')
                    ->label('Cerrada por')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('session_product_total')
                    ->label('Total producto (entregados)')
                    ->alignEnd()
                    ->money('EUR')
                    ->getStateUsing(fn (ShopSession $record): float => (float) $record->deliveredOrders()->sum('product_price')),
                Tables\Columns\TextColumn::make('pending_shop_orders')
                    ->label('Nº pedidos ptes.')
                    ->alignEnd()
                    ->numeric()
                    ->getStateUsing(fn (ShopSession $record): int => $record->orders()->pendingShopSettlement()->count()),
                Tables\Columns\TextColumn::make('pending_shop_product')
                    ->label('A devolver (pte.)')
                    ->alignEnd()
                    ->money('EUR')
                    ->getStateUsing(fn (ShopSession $record): float => (float) $record->orders()->pendingShopSettlement()->sum('product_price')),
            ])
            ->defaultSort('closed_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('ver_resumen')
                    ->label('Resumen')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->color('gray')
                    ->modalHeading(fn (ShopSession $record): string => 'Sesión n.º '.$record->id.' — '.$record->shop->name)
                    ->modalContent(fn (ShopSession $record): View => view(
                        'filament.admin.shop-session-summary-modal',
                        ['session' => $record->load(['shop.hub', 'openedBy', 'closedBy', 'adminSettledBy'])]
                    ))
                    ->modalCancelActionLabel('Cerrar')
                    ->modalSubmitAction(false),
                Tables\Actions\Action::make('recibo_pdf')
                    ->label('Recibo PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('primary')
                    ->action(function (ShopSession $record): StreamedResponse {
                        $record->load(['shop.hub', 'openedBy', 'closedBy', 'adminSettledBy']);

                        $pdf = Pdf::loadView('pdf.shop-session-settlement', [
                            'session' => $record,
                            'orders' => $record->orders()->orderBy('id')->get(),
                            'pendingOrders' => $record->orders()->pendingShopSettlement()->orderBy('id')->get(),
                            'pendingTotal' => (float) $record->orders()->pendingShopSettlement()->sum('product_price'),
                        ]);

                        return response()->streamDownload(
                            function () use ($pdf): void {
                                echo $pdf->output();
                            },
                            'recibo-liquidacion-sesion-'.$record->id.'.pdf',
                            [
                                'Content-Type' => 'application/pdf',
                            ]
                        );
                    }),
                Tables\Actions\Action::make('liquidar_sesion')
                    ->label('Liquidar esta sesión')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Liquidar ventas de esta sesión')
                    ->modalDescription(function (ShopSession $record): string {
                        $n = $record->orders()->pendingShopSettlement()->count();
                        if ($n === 0) {
                            return 'No hay pedidos pendientes de liquidar (efectivo / datáfono entregados).';
                        }
                        $sum = (float) $record->orders()->pendingShopSettlement()->sum('product_price');

                        return "Se liquidarán {$n} pedido(s) por un importe de producto de ".number_format($sum, 2, ',', '.').' € que debe abonarse a la tienda. Luego puede descargar el recibo PDF para firma.';
                    })
                    ->disabled(function (ShopSession $record): bool {
                        return $record->orders()->pendingShopSettlement()->doesntExist();
                    })
                    ->action(function (ShopSession $record): void {
                        $count = ShopSettlementResource::settleShopSessionOrders($record, notify: false);
                        if ($count === 0) {
                            Notification::make()
                                ->title('No había pedidos pendientes de liquidar en esta sesión.')
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title("Liquidados {$count} pedidos de esta sesión.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                //
            ]);
    }

    /**
     * @return Builder<ShopSession>
     */
    protected function getTableQuery(): Builder
    {
        $relationship = $this->getRelationship();

        $query = $relationship instanceof Builder
            ? $relationship
            : $relationship->getQuery();

        return $query
            ->where('status', ShopSessionStatus::Closed)
            ->orderByDesc('closed_at');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }
}
