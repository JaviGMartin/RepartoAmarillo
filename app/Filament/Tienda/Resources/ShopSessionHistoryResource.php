<?php

namespace App\Filament\Tienda\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShopSessionStatus;
use App\Filament\Tienda\Resources\ShopSessionHistoryResource\Pages;
use App\Filament\Tienda\Resources\ShopSessionHistoryResource\RelationManagers;
use App\Models\ShopSession;
use App\Support\TiendaActiveShop;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShopSessionHistoryResource extends Resource
{
    protected static ?string $model = ShopSession::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'Historial de sesiones';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Sesión';

    protected static ?string $pluralModelLabel = 'Sesiones';

    protected static ?string $slug = 'historial-sesiones';

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Sesión cerrada')
                    ->schema([
                        Infolists\Components\TextEntry::make('liquidacion_estado')
                            ->label('Liquidación con empresa')
                            ->badge()
                            ->getStateUsing(fn (ShopSession $record): string => $record->shopSettlementUiState())
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending' => 'Pendiente',
                                'settled' => 'Liquidado',
                                default => 'Sin cobros en calle',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'warning',
                                'settled' => 'success',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('admin_settled_at')
                            ->label('Registrada en administración')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('adminSettledBy.name')
                            ->label('Liquidado por (admin)')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('shop_settlement_acknowledged_at')
                            ->label('Confirmación recepción (tienda)')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Pendiente: confirme en esta pantalla al recibir el importe.'),
                        Infolists\Components\TextEntry::make('shopSettlementAcknowledgedBy.name')
                            ->label('Confirmado por')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('pendiente_producto')
                            ->label('Importe pendiente de liquidar (producto)')
                            ->getStateUsing(function (ShopSession $record): string {
                                if (array_key_exists('pending_shop_product_for_ack', $record->getAttributes())) {
                                    return number_format(
                                        (float) $record->pending_shop_product_for_ack,
                                        2,
                                        ',',
                                        '.'
                                    ).' €';
                                }

                                return number_format(
                                    (float) $record->orders()->pendingShopSettlement()->sum('product_price'),
                                    2,
                                    ',',
                                    '.'
                                ).' €';
                            })
                            ->placeholder('0,00 €'),
                        Infolists\Components\TextEntry::make('opened_at')
                            ->label('Apertura')
                            ->dateTime('d/m/Y H:i'),
                        Infolists\Components\TextEntry::make('closed_at')
                            ->label('Cierre')
                            ->dateTime('d/m/Y H:i'),
                        Infolists\Components\TextEntry::make('openedBy.name')
                            ->label('Abierta por')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('closedBy.name')
                            ->label('Cerrada por')
                            ->placeholder('—'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('N.º sesión')
                    ->sortable(),
                Tables\Columns\TextColumn::make('liquidacion')
                    ->label('Liquidación')
                    ->badge()
                    ->getStateUsing(fn (ShopSession $record): string => $record->shopSettlementUiState())
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pendiente',
                        'settled' => 'Liquidado',
                        default => 'Sin cobros calle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'settled' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('admin_settled_at')
                    ->label('Liquidación admin')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Apertura')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('closed_at')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Pedidos')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('delivered_orders_sum_product_price')
                    ->label('Total producto (entregados)')
                    ->money('EUR')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->defaultSort('closed_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SessionOrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShopSessionHistories::route('/'),
            'view' => Pages\ViewShopSessionHistory::route('/{record}'),
        ];
    }

    /**
     * @return Builder<ShopSession>
     */
    public static function getEloquentQuery(): Builder
    {
        $shopId = TiendaActiveShop::resolveActiveShopId(auth()->user());

        return parent::getEloquentQuery()
            ->where('shop_id', $shopId ?? 0)
            ->where('status', ShopSessionStatus::Closed)
            ->withSum('deliveredOrders', 'product_price')
            ->withCount('orders')
            ->withCount([
                'orders as pending_shop_settlement_count' => fn (Builder $q): Builder => $q->pendingShopSettlement(),
            ])
            ->withExists([
                'orders as has_street_cash_card_delivered' => fn (Builder $q): Builder => $q
                    ->where('status', OrderStatus::Delivered)
                    ->whereIn('payment_method', [PaymentMethod::Cash, PaymentMethod::Card]),
            ]);
    }

    public static function canViewAny(): bool
    {
        $id = TiendaActiveShop::resolveActiveShopId(auth()->user());

        return $id !== null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof ShopSession
            && TiendaActiveShop::resolveActiveShopId(auth()->user()) === (int) $record->shop_id
            && $record->status === ShopSessionStatus::Closed;
    }
}
