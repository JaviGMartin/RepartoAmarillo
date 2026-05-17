<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShopSettlementResource\Pages;
use App\Filament\Resources\ShopSettlementResource\RelationManagers\ShopSessionsRelationManager;
use App\Models\Order;
use App\Models\Shop;
use App\Models\ShopSession;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShopSettlementResource extends Resource
{
    protected static ?string $model = Shop::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationLabel = 'Liquidación con tiendas';

    protected static ?string $modelLabel = 'Saldo con tienda';

    protected static ?string $pluralModelLabel = 'Saldos con tiendas';

    protected static ?string $slug = 'liquidacion-tiendas';

    protected static ?string $navigationGroup = 'Operaciones';

    protected static ?int $navigationSort = 15;

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Tienda')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('Nombre'),
                        Infolists\Components\TextEntry::make('hub.name')
                            ->label('Núcleo')
                            ->placeholder('—'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Tienda')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pending_shop_product')
                    ->label('Ventas a devolver')
                    ->money('EUR')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pending_shop_orders')
                    ->label('Nº pedidos')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('liquidar_ventas')
                    ->label('Liquidar ventas')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Liquidar ventas con esta tienda')
                    ->modalDescription(
                        'Se marcará como liquidado el importe de producto de todos los pedidos pendientes (efectivo/datáfono) de esta tienda, incluidas varias sesiones y pedidos antiguos sin sesión asignada.'
                    )
                    ->action(function (Shop $record): void {
                        $count = static::settleShopOrders($record, notify: false);
                        if ($count === 0) {
                            Notification::make()
                                ->title('No había pedidos pendientes de liquidar con esta tienda.')
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title("Liquidados {$count} pedidos ({$record->name}).")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('liquidar_ventas')
                    ->label('Liquidar ventas')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $total = 0;
                        foreach ($records as $shop) {
                            if ($shop instanceof Shop) {
                                $total += static::settleShopOrders($shop, notify: false);
                            }
                        }

                        $n = Notification::make()
                            ->title($total === 0
                                ? 'Ningún pedido pendiente en las tiendas seleccionadas.'
                                : "Liquidados {$total} pedidos en ".count($records).' tienda(s).');
                        if ($total === 0) {
                            $n->warning();
                        } else {
                            $n->success();
                        }
                        $n->send();
                    }),
            ]);
    }

    public static function settleShopSessionOrders(ShopSession $session, bool $notify = true): int
    {
        $count = 0;
        $batchProductTotal = 0.0;

        DB::transaction(function () use ($session, &$count, &$batchProductTotal): void {
            $batchProductTotal = (float) Order::query()
                ->where('shop_session_id', $session->id)
                ->pendingShopSettlement()
                ->sum('product_price');

            $count = (int) Order::query()
                ->where('shop_session_id', $session->id)
                ->pendingShopSettlement()
                ->update(['shop_settled_at' => now()]);

            if ($count === 0) {
                return;
            }

            $session->refresh();

            if ($session->orders()->pendingShopSettlement()->doesntExist()) {
                $session->forceFill([
                    'admin_settled_at' => now(),
                    'admin_settled_by_id' => auth()->id(),
                ])->save();
            }
        });

        if ($notify && $count > 0) {
            Notification::make()
                ->title("Liquidados {$count} pedidos de la sesión #{$session->id}")
                ->body('Importe de producto liquidado en este paso: '.number_format($batchProductTotal, 2, ',', '.').' €. Puede descargar el recibo PDF de la sesión.')
                ->success()
                ->send();
        }

        return $count;
    }

    public static function settleShopOrders(Shop $shop, bool $notify = true): int
    {
        $count = (int) DB::transaction(function () use ($shop): int {
            return Order::query()
                ->where('shop_id', $shop->id)
                ->pendingShopSettlement()
                ->update(['shop_settled_at' => now()]);
        });

        if ($notify && $count > 0) {
            Notification::make()
                ->title("Liquidados {$count} pedidos ({$shop->name}).")
                ->success()
                ->send();
        }

        return $count;
    }

    /**
     * @return Builder<Shop>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('orders', fn (Builder $q): Builder => $q->pendingShopSettlement())
            ->withSum([
                'orders as pending_shop_product' => fn (Builder $q): Builder => $q->pendingShopSettlement(),
            ], 'product_price')
            ->withCount([
                'orders as pending_shop_orders' => fn (Builder $q): Builder => $q->pendingShopSettlement(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShopSettlements::route('/'),
            'view' => Pages\ViewShopSettlement::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof Shop;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [
            ShopSessionsRelationManager::class,
        ];
    }
}
